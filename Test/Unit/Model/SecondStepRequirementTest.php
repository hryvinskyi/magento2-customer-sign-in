<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Model\SecondStepRequirement;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CustomerFactorsFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\MethodFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SettingsFake;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Who a website's second-step requirement covers, and which of them still owe a second step
 */
class SecondStepRequirementTest extends TestCase
{
    private const WEBSITE = 1;
    private const OTHER_WEBSITE = 2;

    private const GENERAL = 1;
    private const WHOLESALE = 2;
    private const RETAILER = 3;

    /** A customer of the General group */
    private const GENERAL_CUSTOMER = 7;
    /** A customer of the Retailer group */
    private const RETAILER_CUSTOMER = 8;
    /** An id no customer has */
    private const UNKNOWN_CUSTOMER = 404;

    /**
     * @param bool $switchedOn
     * @param list<int>|null $groups The chosen groups, or null to cover every group
     * @param list<MethodFake> $methods
     * @param bool $hasEnforcingFactor
     * @param int $customerId
     * @param bool $covers
     * @param bool $owes
     * @return void
     */
    #[DataProvider('cases')]
    public function testWhomTheRequirementCoversAndWhoOwesASecondStep(
        bool $switchedOn,
        ?array $groups,
        array $methods,
        bool $hasEnforcingFactor,
        int $customerId,
        bool $covers,
        bool $owes
    ): void {
        $settings = new SettingsFake();
        $settings->secondStepRequired[self::WEBSITE] = $switchedOn;
        if ($groups === null) {
            $settings->coversAllGroups = [self::WEBSITE];
        } else {
            $settings->secondStepGroups[self::WEBSITE] = $groups;
        }
        $requirement = $this->requirement($settings, $methods, $hasEnforcingFactor);

        self::assertSame(
            ['covers' => $covers, 'owes' => $owes],
            [
                'covers' => $requirement->covers($customerId, self::WEBSITE),
                'owes' => $requirement->isOwedBy($customerId, self::WEBSITE),
            ]
        );
    }

    /**
     * @return array<string, array{bool, list<int>|null, list<MethodFake>, bool, int, bool, bool}>
     */
    public static function cases(): array
    {
        $app = [new MethodFake('app', [SignInRole::Verification, SignInRole::Enforcement])];

        return [
            'switched off, it covers nobody' => [
                false, [self::GENERAL, self::WHOLESALE], $app, false, self::GENERAL_CUSTOMER, false, false,
            ],
            'a customer of a group not chosen is not covered' => [
                true, [self::GENERAL, self::WHOLESALE], $app, false, self::RETAILER_CUSTOMER, false, false,
            ],
            'a customer of a chosen group with no second step owes one' => [
                true, [self::GENERAL, self::WHOLESALE], $app, false, self::GENERAL_CUSTOMER, true, true,
            ],
            'with no enforcing method switched on, nobody can meet it, so it covers nobody' => [
                true,
                [self::GENERAL],
                [
                    new MethodFake('email', [SignInRole::SignIn]),
                    new MethodFake('key', [SignInRole::Verification, SignInRole::Enforcement], false),
                ],
                false,
                self::GENERAL_CUSTOMER,
                false,
                false,
            ],
            'a customer who has a second step is covered and owes nothing' => [
                true,
                [self::GENERAL],
                $app,
                true,
                self::GENERAL_CUSTOMER,
                true,
                false,
            ],
            'with no group chosen, it covers nobody' => [
                true, [], $app, false, self::GENERAL_CUSTOMER, false, false,
            ],
            'an id no customer has is neither covered nor owing' => [
                true, [self::GENERAL], $app, false, self::UNKNOWN_CUSTOMER, false, false,
            ],
            'covering every group, a customer of a group nobody chose owes a second step' => [
                true, null, $app, false, self::RETAILER_CUSTOMER, true, true,
            ],
            'covering every group, an id no customer has is neither covered nor owing' => [
                true, null, $app, false, self::UNKNOWN_CUSTOMER, false, false,
            ],
        ];
    }

    public function testTheRequirementOfAnotherWebsiteDoesNotApply(): void
    {
        $settings = new SettingsFake();
        $settings->secondStepRequired[self::OTHER_WEBSITE] = true;
        $settings->secondStepGroups[self::OTHER_WEBSITE] = [self::GENERAL];
        $requirement = $this->requirement(
            $settings,
            [new MethodFake('app', [SignInRole::Verification, SignInRole::Enforcement])],
            false
        );

        self::assertSame(
            [false, true],
            [
                $requirement->isOwedBy(self::GENERAL_CUSTOMER, self::WEBSITE),
                $requirement->isOwedBy(self::GENERAL_CUSTOMER, self::OTHER_WEBSITE),
            ]
        );
    }

    /**
     * The requirement over the given settings and methods, for customers whose records hold the group of their name
     *
     * @param SettingsFake $settings
     * @param list<MethodFake> $methods
     * @param bool $hasEnforcingFactor
     * @return SecondStepRequirement
     */
    private function requirement(
        SettingsFake $settings,
        array $methods,
        bool $hasEnforcingFactor
    ): SecondStepRequirement {
        $pool = [];
        foreach ($methods as $method) {
            $pool[$method->getCode()] = $method;
        }
        $factors = new CustomerFactorsFake();
        $factors->requiresVerification = $hasEnforcingFactor;

        return new SecondStepRequirement($settings, new MethodPool($pool), $factors, $this->customers());
    }

    /**
     * Customer records: a General customer and a Retailer customer, and no record for any other id
     *
     * @return CustomerRepositoryInterface
     */
    private function customers(): CustomerRepositoryInterface
    {
        $groups = [self::GENERAL_CUSTOMER => self::GENERAL, self::RETAILER_CUSTOMER => self::RETAILER];
        $customers = $this->createStub(CustomerRepositoryInterface::class);
        $customers->method('getById')->willReturnCallback(function (int $customerId) use ($groups): CustomerInterface {
            if (!isset($groups[$customerId])) {
                throw new NoSuchEntityException(__('No such customer.'));
            }
            $customer = $this->createStub(CustomerInterface::class);
            $customer->method('getGroupId')->willReturn($groups[$customerId]);

            return $customer;
        });

        return $customers;
    }
}
