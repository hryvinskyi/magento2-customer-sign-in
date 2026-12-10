<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\FailureBudget;
use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Model\SecondStepFactors;
use Hryvinskyi\CustomerSignIn\Model\VerificationGate;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\ClockFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CurrentWebsiteFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CustomerFactorsFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\FactorEnrolmentFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\GateRulesFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\MethodFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\OutcomeFactoryFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\PendingSignInStoreFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\RateLimiterFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\RuleFactoryFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SessionOpenerFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SettingsFake;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Finishing a second step: what is refused before the method's check runs, how the entries of a pending sign-in and
 * the customer's hourly budget of failures are spent, and that only a passing check opens the session
 */
class VerificationGateTest extends TestCase
{
    private const CUSTOMER = 7;
    private const OTHER_CUSTOMER = 8;
    private const WEBSITE = 1;
    private const BUDGET = 'customer_sign_in_verify';

    /** The customer's authenticator app: verifies and makes the second step due */
    private const APP = 11;
    /** The customer's email sign-in: proves identity alone, cannot answer a second step */
    private const EMAIL = 12;
    /** Another customer's authenticator app */
    private const OTHERS_APP = 13;
    /** The customer's factor of a verification method switched off for the website */
    private const SWITCHED_OFF = 14;
    /** Another customer's email sign-in: neither theirs nor able to answer */
    private const OTHERS_EMAIL = 15;
    /** The customer's recovery codes */
    private const RECOVERY = 16;

    /**
     * @var ClockFake
     */
    private ClockFake $clock;
    /**
     * @var PendingSignInStoreFake
     */
    private PendingSignInStoreFake $pendings;
    /**
     * @var CustomerFactorsFake
     */
    private CustomerFactorsFake $factors;
    /**
     * @var FactorEnrolmentFake
     */
    private FactorEnrolmentFake $enrolment;
    /**
     * @var SessionOpenerFake
     */
    private SessionOpenerFake $opener;
    /**
     * @var RateLimiterFake
     */
    private RateLimiterFake $limiter;
    /**
     * @var CurrentWebsiteFake
     */
    private CurrentWebsiteFake $website;
    /**
     * @var GateRulesFake
     */
    private GateRulesFake $rules;
    /**
     * @var VerificationGate
     */
    private VerificationGate $gate;

    /**
     * @var int How many times a check ran
     */
    private int $checks = 0;

    protected function setUp(): void
    {
        $this->clock = new ClockFake(new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')));
        $this->pendings = new PendingSignInStoreFake($this->clock);
        $this->factors = new CustomerFactorsFake();
        $this->factors->add(self::APP, self::CUSTOMER, 'app');
        $this->factors->add(self::EMAIL, self::CUSTOMER, 'email');
        $this->factors->add(self::OTHERS_APP, self::OTHER_CUSTOMER, 'app');
        $this->factors->add(self::SWITCHED_OFF, self::CUSTOMER, 'old_app');
        $this->factors->add(self::OTHERS_EMAIL, self::OTHER_CUSTOMER, 'email');
        $this->factors->add(self::RECOVERY, self::CUSTOMER, 'recovery');
        $this->enrolment = new FactorEnrolmentFake();
        $this->opener = new SessionOpenerFake();
        $this->limiter = new RateLimiterFake($this->clock);
        $this->website = new CurrentWebsiteFake(self::WEBSITE);
        $this->rules = new GateRulesFake();

        $this->gate = new VerificationGate(
            pendings: $this->pendings,
            secondStepFactors: new SecondStepFactors($this->factors, new MethodPool([
                'app' => new MethodFake('app', [SignInRole::Verification, SignInRole::Enforcement]),
                'email' => new MethodFake('email', [SignInRole::SignIn]),
                'old_app' => new MethodFake('old_app', [SignInRole::Verification, SignInRole::Enforcement], false),
                'recovery' => new MethodFake('recovery', [SignInRole::Recovery]),
            ])),
            enrolment: $this->enrolment,
            opener: $this->opener,
            budget: new FailureBudget($this->limiter, new RuleFactoryFake(), new SettingsFake()),
            website: $this->website,
            outcomes: new OutcomeFactoryFake(),
            logger: new NullLogger(),
            admissions: $this->rules,
            claims: $this->rules,
            passedListeners: $this->rules,
            failedListeners: $this->rules
        );
    }

    /**
     * Each row breaks one condition and every condition checked after it, with a store's admission refusing and the
     * hourly budget spent too: the reason given is the first in the order, and nothing is checked, counted or opened
     *
     * @return array<string, array{0: bool, 1: int, 2: int, 3: RefusalReason, 4?: bool}>
     */
    public static function refusalsInOrder(): array
    {
        return [
            'no pending sign-in' => [false, self::WEBSITE, self::APP, RefusalReason::NoPending],
            'pending sign-in that outlived its lifetime' => [
                true,
                2,
                self::OTHERS_EMAIL,
                RefusalReason::Expired,
                true,
            ],
            'pending sign-in of another website' => [true, 2, self::OTHERS_EMAIL, RefusalReason::WrongWebsite],
            'factor of another customer' => [true, self::WEBSITE, self::OTHERS_EMAIL, RefusalReason::NotYours],
            'factor whose method can neither verify nor recover' => [
                true,
                self::WEBSITE,
                self::EMAIL,
                RefusalReason::MethodNotAllowed,
            ],
        ];
    }

    #[DataProvider('refusalsInOrder')]
    public function testARefusalComesInItsOrderAndRunsNothing(
        bool $pending,
        int $website,
        int $factorId,
        RefusalReason $reason,
        bool $outlived = false
    ): void {
        if ($pending) {
            $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');
        }
        $this->pendings->outlived = $outlived;
        $this->website->websiteId = $website;
        $this->limiter->spend(self::BUDGET, (string) self::CUSTOMER, 10);
        $this->rules->admission = RefusalReason::TooManyFailures;

        $outcome = $this->gate->verify($factorId, $this->check(true));

        self::assertSame([SignInOutcomeKind::Refused, $reason], [$outcome->getKind(), $outcome->getRefusalReason()]);
        self::assertSame(0, $this->checks);
        self::assertSame(0, $this->rules->claims);
        self::assertSame([], $this->opener->opened);
        self::assertSame(
            $pending && !$outlived ? 0 : null,
            $this->pendings->current?->getEntriesUsed(),
            'A pending sign-in that outlived its lifetime is closed; any other is left as it was.'
        );
    }

    public function testEachWrongEntryCountsDownAndTheFifthDiscardsThePendingSignIn(): void
    {
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');

        $answers = [];
        for ($entry = 1; $entry <= 5; $entry++) {
            $outcome = $this->gate->verify(self::APP, $this->check(false));
            $answers[] = [$outcome->getRefusalReason(), $outcome->getAttemptsLeft()];
        }

        self::assertSame(
            [
                [RefusalReason::WrongCode, 4],
                [RefusalReason::WrongCode, 3],
                [RefusalReason::WrongCode, 2],
                [RefusalReason::WrongCode, 1],
                [RefusalReason::AttemptsExhausted, null],
            ],
            $answers
        );
        self::assertNull($this->pendings->current, 'The password is needed again: no pending sign-in is left.');
        self::assertSame(
            array_fill(0, 5, [self::CUSTOMER, self::WEBSITE]),
            $this->rules->failed,
            'Every wrong entry is told as failed, the one that used the last entry too.'
        );
        self::assertSame(
            RefusalReason::AttemptsExhausted,
            $this->gate->verify(self::APP, $this->check(true))->getRefusalReason(),
            'A later entry is told why the sign-in ended, and is never checked.'
        );
        self::assertSame([], $this->opener->opened);
    }

    public function testTenWrongEntriesWithinAnHourAcrossSignInsRefuseARightOneUntilTheHourHasPassed(): void
    {
        for ($signIn = 1; $signIn <= 2; $signIn++) {
            $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');
            for ($entry = 1; $entry <= 5; $entry++) {
                $this->gate->verify(self::APP, $this->check(false));
            }
        }
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');
        $checksBefore = $this->checks;

        $this->clock->advance(3599);
        $withinTheHour = $this->gate->verify(self::APP, $this->check(true));
        $this->clock->advance(1);
        $afterTheHour = $this->gate->verify(self::APP, $this->check(true));

        self::assertSame(
            [SignInOutcomeKind::Refused, RefusalReason::TooManyFailures],
            [$withinTheHour->getKind(), $withinTheHour->getRefusalReason()]
        );
        self::assertSame(SignInOutcomeKind::SignedIn, $afterTheHour->getKind());
        self::assertSame($checksBefore + 1, $this->checks, 'The refused right entry was never checked.');
        self::assertSame([self::CUSTOMER], $this->opener->opened);
    }

    public function testAnAdmissionsRefusalComesBeforeTheBudgetAndSpendsNothing(): void
    {
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');
        $this->rules->admission = RefusalReason::TooManyFailures;

        $outcome = $this->gate->verify(self::APP, $this->check(true));

        self::assertSame(
            [SignInOutcomeKind::Refused, RefusalReason::TooManyFailures, 5],
            [$outcome->getKind(), $outcome->getRefusalReason(), $outcome->getAttemptsLeft()]
        );
        self::assertSame(0, $this->pendings->current?->getEntriesUsed());
        self::assertSame([0, 0], [$this->checks, $this->rules->claims]);
    }

    public function testAClaimsRefusalSpendsTheEntryWithoutACheck(): void
    {
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');
        $this->rules->claim = RefusalReason::TooManyFailures;

        $outcome = $this->gate->verify(self::APP, $this->check(true));

        self::assertSame(
            [SignInOutcomeKind::Refused, RefusalReason::TooManyFailures, 4],
            [$outcome->getKind(), $outcome->getRefusalReason(), $outcome->getAttemptsLeft()]
        );
        self::assertSame(1, $this->pendings->current?->getEntriesUsed());
        self::assertSame(0, $this->checks);
        self::assertSame([[], [], []], [$this->opener->opened, $this->rules->passed, $this->rules->failed]);
        self::assertSame(
            0,
            $this->limiter->counted(self::BUDGET, (string) self::CUSTOMER),
            'An entry that was never checked is no failure of the customer\'s budget.'
        );
    }

    public function testASpentBudgetLeavesThePendingSignInsEntriesUntouched(): void
    {
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');
        $this->limiter->spend(self::BUDGET, (string) self::CUSTOMER, 10);

        $outcome = $this->gate->verify(self::APP, $this->check(true));

        self::assertSame(RefusalReason::TooManyFailures, $outcome->getRefusalReason());
        self::assertSame(0, $this->pendings->current?->getEntriesUsed());
        self::assertSame(0, $this->checks);
    }

    public function testAnEntryThatCannotBeReservedIsNeverChecked(): void
    {
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');
        $this->pendings->refuseReservations = true;

        $outcome = $this->gate->verify(self::APP, $this->check(true));

        self::assertSame(
            [SignInOutcomeKind::Refused, RefusalReason::AttemptsExhausted],
            [$outcome->getKind(), $outcome->getRefusalReason()]
        );
        self::assertSame(0, $this->checks);
        self::assertNull($this->pendings->current);
        self::assertSame([], $this->opener->opened);
    }

    public function testACheckThatThrowsIsAWrongEntryCountedOnTheBudget(): void
    {
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');

        $outcome = $this->gate->verify(self::APP, static function (): bool {
            throw new \RuntimeException('The ceremony could not be read.');
        });

        self::assertSame(
            [RefusalReason::WrongCode, 4],
            [$outcome->getRefusalReason(), $outcome->getAttemptsLeft()]
        );
        self::assertSame(1, $this->limiter->counted(self::BUDGET, (string) self::CUSTOMER));
        self::assertSame([], $this->opener->opened);
    }

    public function testABudgetThatCouldNotBeCountedLetsTheCheckRun(): void
    {
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');
        $this->limiter->failOpen = true;

        $outcome = $this->gate->verify(self::APP, $this->check(true));

        self::assertSame(SignInOutcomeKind::SignedIn, $outcome->getKind());
    }

    /**
     * @return array<string, array{int}>
     */
    public static function factorsThatAnswer(): array
    {
        return [
            'verification method' => [self::APP],
            'verification method switched off for the website' => [self::SWITCHED_OFF],
            'recovery codes' => [self::RECOVERY],
        ];
    }

    #[DataProvider('factorsThatAnswer')]
    public function testAPassingCheckOpensTheSessionAndMarksTheFactorUsed(int $factorId): void
    {
        $this->pendings->start(self::CUSTOMER, self::WEBSITE, 'password');

        $outcome = $this->gate->verify($factorId, $this->check(true));

        self::assertSame(SignInOutcomeKind::SignedIn, $outcome->getKind());
        self::assertSame([self::CUSTOMER], $this->opener->opened);
        self::assertSame([[self::CUSTOMER, self::WEBSITE]], $this->rules->passed);
        self::assertSame(1, $this->rules->claims, 'The entry was claimed before its check.');
        self::assertSame([$factorId], $this->enrolment->markedUsed);
        self::assertNull($this->pendings->current);
        self::assertSame(0, $this->limiter->counted(self::BUDGET, (string) self::CUSTOMER));
    }

    /**
     * A check that answers as told and counts its runs
     *
     * @param bool $passes
     * @return \Closure(): bool
     */
    private function check(bool $passes): \Closure
    {
        return function () use ($passes): bool {
            $this->checks++;

            return $passes;
        };
    }
}
