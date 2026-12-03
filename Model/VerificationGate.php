<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignIn\Model\Session\SessionOpenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Hryvinskyi\CustomerSignInApi\Api\VerificationGateInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

/**
 * Finishes the second step of the session's pending sign-in
 *
 * Refusals come in a fixed order, each before the method's check runs: no pending sign-in, or one that outlived
 * its lifetime (closed by this refusal, so that any lookup before it still found it expired), a pending sign-in of
 * another website, a factor of another customer, a factor whose method can neither verify nor recover, and the
 * customer's hourly budget of failed entries spent. Then one entry of the pending sign-in is reserved by its store;
 * without one the pending sign-in is discarded and the check never runs, so parallel requests cannot check more
 * often than the pending sign-in allows. A check that passes opens the session; one that fails, or throws, is
 * counted on the budget, and the entry that used the last one discards the pending sign-in.
 *
 * The budget is a sliding window of an hour per customer across pending sign-ins. It is checked without being
 * counted, and only failures count. When the limiter cannot count, the check goes on: the per-sign-in entries still
 * bound it exactly. A factor of a method switched off for the website still answers: switching a method off does not
 * lock out the customers who have it.
 */
class VerificationGate implements VerificationGateInterface
{
    private const BUDGET_BUCKET = 'customer_sign_in_verify';
    private const BUDGET_WINDOW_SECONDS = 3600;

    /**
     * @param PendingSignInStoreInterface $pendings
     * @param CustomerFactorsInterface $factors
     * @param SignInMethodPoolInterface $methods
     * @param FactorEnrolmentInterface $enrolment
     * @param SessionOpenerInterface $opener
     * @param RuleRateLimiterInterface $limiter
     * @param RateLimitRuleFactoryInterface $rules
     * @param VerifyFailureLimitInterface $settings
     * @param CurrentWebsiteInterface $website
     * @param SignInOutcomeFactoryInterface $outcomes
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly PendingSignInStoreInterface $pendings,
        private readonly CustomerFactorsInterface $factors,
        private readonly SignInMethodPoolInterface $methods,
        private readonly FactorEnrolmentInterface $enrolment,
        private readonly SessionOpenerInterface $opener,
        private readonly RuleRateLimiterInterface $limiter,
        private readonly RateLimitRuleFactoryInterface $rules,
        private readonly VerifyFailureLimitInterface $settings,
        private readonly CurrentWebsiteInterface $website,
        private readonly SignInOutcomeFactoryInterface $outcomes,
        private readonly LoggerInterface $logger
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
        $factor = $this->pendingCustomersFactor($pending, $factorId);
        if ($factor === null) {
            return $this->outcomes->refused(RefusalReason::NotYours, $left);
        }
        if (!$this->answersASecondStep($factor)) {
            return $this->outcomes->refused(RefusalReason::MethodNotAllowed, $left);
        }
        $budget = $this->budget($pending);
        $subject = (string) $pending->getCustomerId();
        if ($this->limiter->consume($budget, $subject, 0)->getRemaining() === 0) {
            return $this->outcomes->refused(RefusalReason::TooManyFailures, $left);
        }
        if (!$this->pendings->reserveEntry($pending)) {
            $this->pendings->close($pending);

            return $this->outcomes->refused(RefusalReason::AttemptsExhausted, null);
        }

        if ($this->passes($check, $factor)) {
            $this->pendings->close($pending);
            $this->enrolment->markUsed($factor->getFactorId());
            $this->opener->open($pending->getCustomerId());

            return $this->outcomes->signedIn();
        }

        $this->limiter->consume($budget, $subject, 1);
        $left = $pending->attemptsLeftAfterOneMore();
        if ($left === 0) {
            $this->pendings->close($pending);

            return $this->outcomes->refused(RefusalReason::AttemptsExhausted, null);
        }

        return $this->outcomes->refused(RefusalReason::WrongCode, $left);
    }

    /**
     * The factor, when it belongs to the customer of the pending sign-in
     *
     * @param PendingSignIn $pending
     * @param int $factorId
     * @return FactorInterface|null
     */
    private function pendingCustomersFactor(PendingSignIn $pending, int $factorId): ?FactorInterface
    {
        try {
            return $this->factors->get($pending->getCustomerId(), $factorId);
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    /**
     * Whether the factor's method can answer a second step, switched on or not
     *
     * @param FactorInterface $factor
     * @return bool
     */
    private function answersASecondStep(FactorInterface $factor): bool
    {
        try {
            $roles = $this->methods->get($factor->getMethodCode())->getRoles();
        } catch (NoSuchEntityException) {
            return false;
        }

        return in_array(SignInRole::Verification, $roles, true) || in_array(SignInRole::Recovery, $roles, true);
    }

    /**
     * The customer's hourly budget of failed entries
     *
     * @param PendingSignIn $pending
     * @return RateLimitRuleInterface
     */
    private function budget(PendingSignIn $pending): RateLimitRuleInterface
    {
        return $this->rules->create(
            RateLimitRuleInterface::SLIDING_WINDOW,
            self::BUDGET_BUCKET,
            $this->settings->verifyFailuresPerHour($pending->getWebsiteId()),
            self::BUDGET_WINDOW_SECONDS
        );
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
