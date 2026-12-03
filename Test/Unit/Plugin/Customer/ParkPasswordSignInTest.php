<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Plugin\Customer;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordSignInGuard;
use Hryvinskyi\CustomerSignIn\Model\PendingSignIn;
use Hryvinskyi\CustomerSignIn\Plugin\Customer\ParkPasswordSignIn;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\ClockFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CurrentWebsiteFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CustomerFactorsFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\LoginTracesFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\PendingSignInStoreFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SignInStampFake;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\Session;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A session the platform opens for a customer whose password was checked in the same request: it is parked as a
 * pending sign-in when the customer's second step is due, and the traces the password check's login event left in
 * the session are erased; it is opened and stamped as a proven sign-in otherwise; a session opened without a password
 * check is left alone
 */
class ParkPasswordSignInTest extends TestCase
{
    private const CUSTOMER = 7;
    private const OTHER_CUSTOMER = 8;
    private const WEBSITE = 3;
    private const NOW = '2026-12-02 10:00:00';

    /**
     * @var PasswordCheckRegistry
     */
    private PasswordCheckRegistry $checks;
    /**
     * @var CustomerFactorsFake
     */
    private CustomerFactorsFake $factors;
    /**
     * @var PendingSignInStoreFake
     */
    private PendingSignInStoreFake $pendings;
    /**
     * @var SignInStampFake
     */
    private SignInStampFake $stamp;
    /**
     * @var LoginTracesFake
     */
    private LoginTracesFake $traces;
    /**
     * @var ParkPasswordSignIn
     */
    private ParkPasswordSignIn $plugin;
    /**
     * @var bool
     */
    private bool $proceeded = false;

    protected function setUp(): void
    {
        $clock = new ClockFake(new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC')));
        $this->checks = new PasswordCheckRegistry();
        $this->factors = new CustomerFactorsFake();
        $this->pendings = new PendingSignInStoreFake($clock);
        $this->stamp = new SignInStampFake();
        $this->traces = new LoginTracesFake();
        $this->plugin = new ParkPasswordSignIn(
            new PasswordSignInGuard(
                $this->checks,
                $this->factors,
                $this->pendings,
                new CurrentWebsiteFake(self::WEBSITE),
                $this->stamp,
                $clock
            ),
            $this->traces
        );
    }

    /**
     * @return array<string, array{int|null, bool, bool, bool, int|null}>
     */
    public static function signIns(): array
    {
        return [
            // checked for, second step due, then: session opened, parked and traces erased, stamped for
            'password checked, second step due: parked' => [self::CUSTOMER, true, false, true, null],
            'password checked, no second step: opened, stamped' => [self::CUSTOMER, false, true, false, self::CUSTOMER],
            'no password check, second step due: opened' => [null, true, true, false, null],
            'password checked for another customer: opened' => [self::OTHER_CUSTOMER, true, true, false, null],
        ];
    }

    #[DataProvider('signIns')]
    public function testASessionForThePasswordCheckedCustomerIsParkedOnlyWhenTheSecondStepIsDue(
        ?int $checkedFor,
        bool $secondStepDue,
        bool $opened,
        bool $parked,
        ?int $stampedFor
    ): void {
        if ($checkedFor !== null) {
            $this->checks->record($checkedFor);
        }
        $this->factors->requiresVerification = $secondStepDue;
        $session = $this->createStub(Session::class);
        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getId')->willReturn(self::CUSTOMER);

        $returned = $this->plugin->aroundSetCustomerDataAsLoggedIn($session, $this->proceed($session), $customer);

        self::assertSame($session, $returned);
        self::assertSame($opened, $this->proceeded, 'Whether the session was opened');
        self::assertSame($parked, $this->checks->isParkedInThisRequest(), 'Whether the request reports a park');
        self::assertSame($parked ? [self::CUSTOMER] : [], $this->traces->erasedFor, 'The login traces erased for');
        self::assertSame(
            $parked ? [self::CUSTOMER, self::WEBSITE, 'password'] : null,
            $this->pending(),
            'The pending sign-in started'
        );
        self::assertSame($stampedFor, $this->stamp->customerId(), 'The customer stamped as proven');
        self::assertSame(
            $stampedFor === null ? null : self::NOW,
            $this->stamp->recordedAt()?->format('Y-m-d H:i:s'),
            'The moment stamped'
        );
    }

    public function testASessionOpenedFromTheCustomerModelIsParkedTheSameWay(): void
    {
        $this->checks->record(self::CUSTOMER);
        $this->factors->requiresVerification = true;
        $session = $this->createStub(Session::class);
        $customer = $this->createStub(Customer::class);
        $customer->method('getId')->willReturn((string) self::CUSTOMER);

        $this->plugin->aroundSetCustomerAsLoggedIn($session, $this->proceed($session), $customer);

        self::assertFalse($this->proceeded);
        self::assertSame([self::CUSTOMER, self::WEBSITE, 'password'], $this->pending());
    }

    /**
     * The platform's own method, which only notes that it ran
     *
     * @param Session $session
     * @return callable
     */
    private function proceed(Session $session): callable
    {
        return function () use ($session): Session {
            $this->proceeded = true;

            return $session;
        };
    }

    /**
     * The started pending sign-in: its customer, website and first method
     *
     * @return array{int, int, string}|null
     */
    private function pending(): ?array
    {
        $pending = $this->pendings->get();

        return $pending instanceof PendingSignIn
            ? [$pending->getCustomerId(), $pending->getWebsiteId(), $pending->getFirstMethodCode()]
            : null;
    }
}
