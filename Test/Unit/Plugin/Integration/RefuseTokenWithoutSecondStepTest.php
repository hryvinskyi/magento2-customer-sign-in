<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Plugin\Integration;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordSignInGuard;
use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Model\SecondStepRequirement;
use Hryvinskyi\CustomerSignIn\Plugin\Integration\RefuseTokenWithoutSecondStep;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\ClockFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CurrentWebsiteFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CustomerAccountScopeFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CustomerFactorsFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\MethodFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\PendingSignInStoreFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SettingsFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SignInStampFake;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SecondStepSetUpRequiredException;
use Hryvinskyi\CustomerSignInApi\Api\Exception\VerificationRequiredException;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Integration\Api\UserTokenIssuerInterface;
use Magento\Integration\Model\CustomUserContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An access token is refused to a customer whose password was checked in the request when their second step is due,
 * or when the requirement of their own website covers them and they have not set up a second step; a token issued
 * without a password check, a token for a customer the requirement of their own website does not cover, and a token
 * for any other kind of user with the same id are issued
 */
class RefuseTokenWithoutSecondStepTest extends TestCase
{
    private const USER_ID = 7;

    /**
     * The id of the customer group the customer of the test belongs to
     */
    private const GROUP = 1;

    /**
     * The website the customer's account belongs to
     */
    private const OWN_WEBSITE = 2;

    /**
     * The website the request runs on
     */
    private const REQUEST_WEBSITE = 1;

    /**
     * @param int $userType
     * @param bool $passwordChecked
     * @param bool $hasSecondStep
     * @param list<int> $requiredOn The websites whose requirement covers the customer's group
     * @param class-string<\Exception>|null $refusal
     * @return void
     */
    #[DataProvider('tokenRequests')]
    public function testWhoIsRefusedATokenByPassword(
        int $userType,
        bool $passwordChecked,
        bool $hasSecondStep,
        array $requiredOn,
        ?string $refusal
    ): void {
        $plugin = $this->plugin($passwordChecked, $hasSecondStep, $requiredOn);

        $caught = null;
        try {
            $plugin->beforeCreate(
                $this->createStub(UserTokenIssuerInterface::class),
                new CustomUserContext(self::USER_ID, $userType)
            );
        } catch (\Exception $exception) {
            $caught = $exception::class;
        }

        self::assertSame($refusal, $caught);
    }

    /**
     * @return array<string, array{int, bool, bool, list<int>, class-string<\Exception>|null}>
     */
    public static function tokenRequests(): array
    {
        $customer = UserContextInterface::USER_TYPE_CUSTOMER;
        $admin = UserContextInterface::USER_TYPE_ADMIN;

        return [
            // The requirement is met by the second step, so only the second step decides
            'a covered customer whose second step is due' => [
                $customer, true, true, [self::OWN_WEBSITE], VerificationRequiredException::class,
            ],
            'a customer who owes a second step on their own website' => [
                $customer, true, false, [self::OWN_WEBSITE], SecondStepSetUpRequiredException::class,
            ],
            // A shared account cannot dodge the requirement through a website whose requirement is off, nor be held
            // to the requirement of a website it does not belong to
            'a customer covered only on the website of the request' => [
                $customer, true, false, [self::REQUEST_WEBSITE], null,
            ],
            // A token issued without a password check, such as one an administrator issues for the customer
            'a customer who owes a second step but whose password was not checked' => [
                $customer, false, false, [self::OWN_WEBSITE], null,
            ],
            'an administrator with the id of a customer whose second step is due' => [
                $admin, true, true, [], null,
            ],
            'an administrator with the id of a customer who owes a second step' => [
                $admin, true, false, [self::OWN_WEBSITE], null,
            ],
        ];
    }

    /**
     * The plugin over the real guard and requirement, for a customer of the test's group on their own website
     *
     * @param bool $passwordChecked
     * @param bool $hasSecondStep
     * @param list<int> $requiredOn
     * @return RefuseTokenWithoutSecondStep
     */
    private function plugin(bool $passwordChecked, bool $hasSecondStep, array $requiredOn): RefuseTokenWithoutSecondStep
    {
        $clock = new ClockFake(new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')));
        $checks = new PasswordCheckRegistry();
        if ($passwordChecked) {
            $checks->record(self::USER_ID);
        }
        $factors = new CustomerFactorsFake();
        $factors->requiresVerification = $hasSecondStep;
        $settings = new SettingsFake();
        foreach ($requiredOn as $websiteId) {
            $settings->secondStepRequired[$websiteId] = true;
            $settings->secondStepGroups[$websiteId] = [self::GROUP];
        }
        $methods = new MethodPool([
            'app' => new MethodFake('app', [SignInRole::Verification, SignInRole::Enforcement]),
        ]);

        return new RefuseTokenWithoutSecondStep(
            new PasswordSignInGuard(
                $checks,
                $factors,
                new PendingSignInStoreFake($clock),
                new CurrentWebsiteFake(self::REQUEST_WEBSITE),
                new SignInStampFake(),
                $clock
            ),
            $checks,
            new SecondStepRequirement($settings, $methods, $factors, $this->customers()),
            new CustomerAccountScopeFake(true, self::OWN_WEBSITE)
        );
    }

    /**
     * Customer records: every customer belongs to the test's group
     *
     * @return CustomerRepositoryInterface
     */
    private function customers(): CustomerRepositoryInterface
    {
        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getGroupId')->willReturn(self::GROUP);
        $customers = $this->createStub(CustomerRepositoryInterface::class);
        $customers->method('getById')->willReturn($customer);

        return $customers;
    }
}
