<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignIn\Model\Session\SessionOpenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepFailedListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInPassedListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationAdmissionInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationClaimInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationGateInterface;
use Psr\Log\LoggerInterface;

/**
 * Finishes the second step of the session's pending sign-in
 *
 * Refusals come in a fixed order, each before the method's check runs: no pending sign-in, one whose entries were
 * used up, or one that outlived its lifetime (closed by this refusal, so that any lookup before it still found it
 * expired), a pending sign-in of another website, a factor of another customer, a factor whose method can neither
 * verify nor recover, a refusal of one of the store's admissions, and the customer's hourly budget of failed entries
 * spent. None of them spends anything. Then one entry of the pending sign-in is reserved by its store; without one
 * the pending sign-in is closed and the check never runs, so parallel requests cannot check more often than the
 * pending sign-in allows. The store's claims are asked next: one may count the entry, and a refusal spends it without
 * a check. A check that passes opens the session and is told to the step listeners as passed; one that fails, or
 * throws, is counted on the budget and told as failed, and the entry that used the last one closes the pending
 * sign-in, which the session still holds, so that later lookups say its entries were used up.
 *
 * The budget is the customer's, across pending sign-ins; it is checked without being counted, and only failures
 * count. A factor of a method switched off for the website still answers: switching a method off does not lock out
 * the customers who have it.
 */
class VerificationGate implements VerificationGateInterface
{
    /**
     * @param PendingSignInStoreInterface $pendings
     * @param SecondStepFactorsInterface $secondStepFactors
     * @param FactorEnrolmentInterface $enrolment
     * @param SessionOpenerInterface $opener
     * @param FailureBudgetInterface $budget
     * @param CurrentWebsiteInterface $website
     * @param SignInOutcomeFactoryInterface $outcomes
     * @param LoggerInterface $logger
     * @param VerificationAdmissionInterface $admissions
     * @param VerificationClaimInterface $claims
     * @param SignInPassedListenerInterface $passedListeners
     * @param SecondStepFailedListenerInterface $failedListeners
     */
    public function __construct(
        private readonly PendingSignInStoreInterface $pendings,
        private readonly SecondStepFactorsInterface $secondStepFactors,
        private readonly FactorEnrolmentInterface $enrolment,
        private readonly SessionOpenerInterface $opener,
        private readonly FailureBudgetInterface $budget,
        private readonly CurrentWebsiteInterface $website,
        private readonly SignInOutcomeFactoryInterface $outcomes,
        private readonly LoggerInterface $logger,
        private readonly VerificationAdmissionInterface $admissions,
        private readonly VerificationClaimInterface $claims,
        private readonly SignInPassedListenerInterface $passedListeners,
        private readonly SecondStepFailedListenerInterface $failedListeners
    ) {
    }

    /**
     * @inheritDoc
     */
    public function verify(int $factorId, \Closure $check): SignInOutcomeInterface
    {
        $pending = $this->pendings->get();
        if ($pending instanceof PendingSignInAbsence) {
            if ($pending === PendingSignInAbsence::Expired) {
                $this->pendings->discard();
            }

            return $this->outcomes->refused($pending->refusalReason(), null);
        }
        $left = $pending->attemptsLeft();
        if ($pending->getWebsiteId() !== $this->website->getId()) {
            return $this->outcomes->refused(RefusalReason::WrongWebsite, $left);
        }
        $factor = $this->secondStepFactors->customersFactor($pending->getCustomerId(), $factorId);
        if ($factor === null) {
            return $this->outcomes->refused(RefusalReason::NotYours, $left);
        }
        if (!$this->secondStepFactors->answersASecondStep($factor)) {
            return $this->outcomes->refused(RefusalReason::MethodNotAllowed, $left);
        }
        $customerId = $pending->getCustomerId();
        $websiteId = $pending->getWebsiteId();
        $admission = $this->admissions->refusal($customerId, $websiteId);
        if ($admission !== null) {
            return $this->outcomes->refused($admission, $left);
        }
        if ($this->budget->isSpent($customerId, $websiteId)) {
            return $this->outcomes->refused(RefusalReason::TooManyFailures, $left);
        }
        if (!$this->pendings->reserveEntry($pending)) {
            $this->pendings->close($pending);

            return $this->outcomes->refused(RefusalReason::AttemptsExhausted, null);
        }
        $claim = $this->claims->claim($customerId, $websiteId);
        if ($claim !== null) {
            return $this->outcomes->refused($claim, $pending->attemptsLeftAfterOneMore());
        }

        if ($this->passes($check, $factor)) {
            $this->pendings->close($pending);
            $this->enrolment->markUsed($factor->getFactorId());
            $this->opener->open($customerId);
            $this->passedListeners->passed($customerId, $websiteId);

            return $this->outcomes->signedIn();
        }

        $this->budget->countFailure($customerId, $websiteId);
        $this->failedListeners->failed($customerId, $websiteId);
        $left = $pending->attemptsLeftAfterOneMore();
        if ($left === 0) {
            $this->pendings->close($pending);

            return $this->outcomes->refused(RefusalReason::AttemptsExhausted, null);
        }

        return $this->outcomes->refused(RefusalReason::WrongCode, $left);
    }

    /**
     * Run the method's check; one that throws has failed
     *
     * @param \Closure $check
     * @phpstan-param \Closure(): bool $check
     * @param FactorInterface $factor
     * @return bool
     */
    private function passes(\Closure $check, FactorInterface $factor): bool
    {
        try {
            return $check() === true;
        } catch (\Throwable $exception) {
            $this->logger->error('A second-step check failed with an error and was counted as a wrong entry.', [
                'method' => $factor->getMethodCode(),
                'exception' => $exception,
            ]);

            return false;
        }
    }
}
