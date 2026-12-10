<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Model\SecondStepFactors;
use Hryvinskyi\CustomerSignIn\Model\SignInFlow;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\ClockFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CurrentWebsiteFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\GateRulesFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CustomerAccountScopeFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CustomerFactorsFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\MethodFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\OutcomeFactoryFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\PendingSignInStoreFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SessionOpenerFake;
use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterfaceFactory;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The end of a first step: the session opens, or a pending sign-in waits for the second step, or the method is
 * refused, or the account belongs to another website than the request's while accounts are kept per website; only a
 * first step that also proved a second step is told to the passed listeners; cancelling closes the waiting sign-in,
 * one that outlived its lifetime included; and a session whose pending sign-in can no longer be answered says why
 */
class SignInFlowTest extends TestCase
{
    private const CUSTOMER = 7;
    private const WEBSITE = 3;
    private const OTHER_WEBSITE = 4;

    /**
     * @var PendingSignInStoreFake
     */
    private PendingSignInStoreFake $pendings;
    /**
     * @var CustomerFactorsFake
     */
    private CustomerFactorsFake $factors;
    /**
     * @var SessionOpenerFake
     */
    private SessionOpenerFake $opener;
    /**
     * @var CustomerAccountScopeFake
     */
    private CustomerAccountScopeFake $accounts;
    /**
     * @var GateRulesFake
     */
    private GateRulesFake $steps;
    /**
     * @var SignInFlow
     */
    private SignInFlow $flow;

    protected function setUp(): void
    {
        $this->pendings = new PendingSignInStoreFake(
            new ClockFake(new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')))
        );
        $this->factors = new CustomerFactorsFake();
        $this->opener = new SessionOpenerFake();
        $this->accounts = new CustomerAccountScopeFake(true, self::WEBSITE);
        $this->steps = new GateRulesFake();

        $methods = new MethodPool([
            'email' => new MethodFake('email', [SignInRole::SignIn]),
            'device_key' => new MethodFake('device_key', [SignInRole::SignIn, SignInRole::Verification]),
            'magic' => new MethodFake('magic', [SignInRole::SignIn], false),
            'app' => new MethodFake('app', [SignInRole::Verification, SignInRole::Enforcement]),
        ]);
        $this->flow = new SignInFlow(
            methods: $methods,
            factors: $this->factors,
            secondStepFactors: new SecondStepFactors($this->factors, $methods),
            pendings: $this->pendings,
            opener: $this->opener,
            website: new CurrentWebsiteFake(self::WEBSITE),
            accounts: $this->accounts,
            outcomes: new OutcomeFactoryFake(),
            pendingViews: $this->createMock(PendingSignInInterfaceFactory::class),
            passedListeners: $this->steps
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function methodsThatCannotSignIn(): array
    {
        return [
            'no installed module contributes it' => ['nope'],
            'switched off for the website' => ['magic'],
            'cannot prove identity alone' => ['app'],
        ];
    }

    #[DataProvider('methodsThatCannotSignIn')]
    public function testAMethodThatCannotSignInIsRefusedAndNothingOpens(string $method): void
    {
        $outcome = $this->flow->completeFirstStep(self::CUSTOMER, $method);

        self::assertSame(
            [SignInOutcomeKind::Refused, RefusalReason::MethodNotAllowed],
            [$outcome->getKind(), $outcome->getRefusalReason()]
        );
        self::assertSame([], $this->opener->opened);
        self::assertNull($this->pendings->current);
    }

    public function testWithNoSecondStepDueTheSessionOpens(): void
    {
        $this->factors->requiresVerification = false;

        $outcome = $this->flow->completeFirstStep(self::CUSTOMER, 'email');

        self::assertSame(SignInOutcomeKind::SignedIn, $outcome->getKind());
        self::assertSame([self::CUSTOMER], $this->opener->opened);
        self::assertSame([], $this->steps->passed, 'A method that only signs in proves no second step');
        self::assertNull($this->pendings->current);
    }

    public function testWithASecondStepDueAPendingSignInWaitsAndNothingOpens(): void
    {
        $this->factors->requiresVerification = true;

        $outcome = $this->flow->completeFirstStep(self::CUSTOMER, 'email');

        self::assertSame(
            [SignInOutcomeKind::VerificationRequired, 5],
            [$outcome->getKind(), $outcome->getAttemptsLeft()]
        );
        self::assertSame([[], []], [$this->opener->opened, $this->steps->passed]);
        $pending = $this->pendings->current;
        self::assertNotNull($pending);
        self::assertSame(
            [self::CUSTOMER, self::WEBSITE, 'email'],
            [$pending->getCustomerId(), $pending->getWebsiteId(), $pending->getFirstMethodCode()]
        );
    }

    public function testAMethodThatAlsoVerifiesOpensTheSessionWhenASecondStepIsDue(): void
    {
        $this->factors->requiresVerification = true;

        $outcome = $this->flow->completeFirstStep(self::CUSTOMER, 'device_key');

        self::assertSame(SignInOutcomeKind::SignedIn, $outcome->getKind());
        self::assertSame([self::CUSTOMER], $this->opener->opened);
        self::assertSame([[self::CUSTOMER, self::WEBSITE]], $this->steps->passed, 'The session it opened is told.');
        self::assertNull($this->pendings->current);
    }

    /**
     * @return array<string, array{bool, int, bool, SignInOutcomeKind, RefusalReason|null, list<int>}>
     */
    public static function accountWebsites(): array
    {
        return [
            // per website, the account's website, second step due, then: outcome, reason, sessions opened for
            'per website, the account is on another website: refused, no session' => [
                true, self::OTHER_WEBSITE, false, SignInOutcomeKind::Refused, RefusalReason::WrongWebsite, [],
            ],
            'per website, the account is on another website, second step due: refused, nothing pends' => [
                true, self::OTHER_WEBSITE, true, SignInOutcomeKind::Refused, RefusalReason::WrongWebsite, [],
            ],
            'shared by every website, the account is on another website: signed in' => [
                false, self::OTHER_WEBSITE, false, SignInOutcomeKind::SignedIn, null, [self::CUSTOMER],
            ],
        ];
    }

    /**
     * @param bool $perWebsite
     * @param int $accountWebsite
     * @param bool $secondStepDue
     * @param SignInOutcomeKind $kind
     * @param RefusalReason|null $reason
     * @param list<int> $opened
     */
    #[DataProvider('accountWebsites')]
    public function testAnAccountKeptOnAnotherWebsiteIsRefusedOnlyWhileAccountsArePerWebsite(
        bool $perWebsite,
        int $accountWebsite,
        bool $secondStepDue,
        SignInOutcomeKind $kind,
        ?RefusalReason $reason,
        array $opened
    ): void {
        $this->accounts->perWebsite = $perWebsite;
        $this->accounts->websiteId = $accountWebsite;
        $this->factors->requiresVerification = $secondStepDue;

        $outcome = $this->flow->completeFirstStep(self::CUSTOMER, 'email');

        self::assertSame([$kind, $reason], [$outcome->getKind(), $outcome->getRefusalReason()]);
        self::assertSame($opened, $this->opener->opened, 'The sessions opened');
        self::assertNull($this->pendings->current, 'No pending sign-in waits');
    }

    public function testCancellingClosesAPendingSignInThatOutlivedItsLifetime(): void
    {
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'email');
        $this->pendings->outlived = true;

        $this->flow->cancelPending();

        self::assertNull($this->pendings->current, 'No later second step is told it expired: there is none to finish');
    }

    /**
     * @return array<string, array{string, RefusalReason|null}>
     */
    public static function pendingStates(): array
    {
        return [
            'it outlived its lifetime' => ['outlived', RefusalReason::Expired],
            'every entry it allows was used, and it is still open' => ['used up', RefusalReason::AttemptsExhausted],
            'every entry it allows was used, and the last one closed it' => [
                'used up and closed',
                RefusalReason::AttemptsExhausted,
            ],
            'it can still be answered' => ['live', null],
            'none was started, or it was finished or cancelled' => ['none', null],
        ];
    }

    #[DataProvider('pendingStates')]
    public function testASessionWhosePendingSignInEndedSaysWhy(string $state, ?RefusalReason $endedBy): void
    {
        if ($state !== 'none') {
            $pending = $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'email');
            $this->pendings->outlived = $state === 'outlived';
            while (str_starts_with($state, 'used up') && $this->pendings->reserveEntry($pending)) {
                $pending = $this->pendings->current ?? $pending;
            }
            if ($state === 'used up and closed') {
                $this->pendings->close($pending);
            }
        }

        self::assertSame($endedBy, $this->flow->pendingEndedBy());
    }
}
