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
use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterfaceFactory;
use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Hryvinskyi\CustomerSignInApi\Api\SignInPassedListenerInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Decides what a first step that proved identity leads to
 *
 * Only a method that is installed, switched on for the current website and able to sign in alone finishes a first
 * step. While customer accounts are kept per website, an account signs in only on the website it belongs to: a proof
 * made for it elsewhere opens nothing and starts nothing. The session opens when no second step is due, or when the
 * method can also answer one, because its own proof already counts as both steps; otherwise a pending sign-in waits
 * in the session, replacing any older one. Only a session opened by a method that can also answer a second step is
 * told to the store's step listeners as passed: a method that only signs in proved no second step, so a guess of what
 * it asks for never counts as one.
 */
class SignInFlow implements SignInFlowInterface
{
    /**
     * @param SignInMethodPoolInterface $methods
     * @param CustomerFactorsInterface $factors
     * @param SecondStepFactorsInterface $secondStepFactors
     * @param PendingSignInStoreInterface $pendings
     * @param SessionOpenerInterface $opener
     * @param CurrentWebsiteInterface $website
     * @param CustomerAccountScopeInterface $accounts
     * @param SignInOutcomeFactoryInterface $outcomes
     * @param PendingSignInInterfaceFactory $pendingViews
     * @param SignInPassedListenerInterface $passedListeners
     */
    public function __construct(
        private readonly SignInMethodPoolInterface $methods,
        private readonly CustomerFactorsInterface $factors,
        private readonly SecondStepFactorsInterface $secondStepFactors,
        private readonly PendingSignInStoreInterface $pendings,
        private readonly SessionOpenerInterface $opener,
        private readonly CurrentWebsiteInterface $website,
        private readonly CustomerAccountScopeInterface $accounts,
        private readonly SignInOutcomeFactoryInterface $outcomes,
        private readonly PendingSignInInterfaceFactory $pendingViews,
        private readonly SignInPassedListenerInterface $passedListeners
    ) {
    }

    /**
     * @inheritDoc
     */
    public function completeFirstStep(int $customerId, string $methodCode): SignInOutcomeInterface
    {
        $websiteId = $this->website->getId();
        $method = $this->signInMethod($methodCode, $websiteId);
        if ($method === null) {
            return $this->outcomes->refused(RefusalReason::MethodNotAllowed, null);
        }
        if (!$this->belongsHere($customerId, $websiteId)) {
            return $this->outcomes->refused(RefusalReason::WrongWebsite, null);
        }

        $provesASecondStep = in_array(SignInRole::Verification, $method->getRoles(), true);
        if ($provesASecondStep || !$this->factors->requiresVerification($customerId)) {
            $this->opener->open($customerId);
            if ($provesASecondStep) {
                $this->passedListeners->passed($customerId, $websiteId);
            }

            return $this->outcomes->signedIn();
        }

        $pending = $this->pendings->start($customerId, $websiteId, $methodCode);

        return $this->outcomes->verificationRequired($pending->attemptsLeft());
    }

    /**
     * @inheritDoc
     */
    public function pending(): ?PendingSignInInterface
    {
        $pending = $this->pendings->get();
        if ($pending instanceof PendingSignInAbsence || $pending->attemptsLeft() === 0) {
            return null;
        }

        return $this->pendingViews->create([
            'customerId' => $pending->getCustomerId(),
            'websiteId' => $pending->getWebsiteId(),
            'firstMethodCode' => $pending->getFirstMethodCode(),
            'startedAt' => $pending->getStartedAt(),
            'attemptsLeft' => $pending->attemptsLeft(),
            'verificationFactors' => $this->verificationFactors($pending->getCustomerId()),
            'failedAttempts' => $pending->getEntriesUsed(),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function pendingEndedBy(): ?RefusalReason
    {
        $pending = $this->pendings->get();
        if ($pending instanceof PendingSignInAbsence) {
            return $pending === PendingSignInAbsence::None ? null : $pending->refusalReason();
        }

        return $pending->attemptsLeft() === 0 ? RefusalReason::AttemptsExhausted : null;
    }

    /**
     * @inheritDoc
     */
    public function cancelPending(): void
    {
        $this->pendings->discard();
    }

    /**
     * The method of a first step, when it may finish one on the website
     *
     * @param string $methodCode
     * @param int $websiteId
     * @return SignInMethodInterface|null
     */
    private function signInMethod(string $methodCode, int $websiteId): ?SignInMethodInterface
    {
        try {
            $method = $this->methods->get($methodCode);
        } catch (NoSuchEntityException) {
            return null;
        }
        if (!in_array(SignInRole::SignIn, $method->getRoles(), true) || !$method->isEnabled($websiteId)) {
            return null;
        }

        return $method;
    }

    /**
     * Whether the customer's account may sign in on the website
     *
     * @param int $customerId
     * @param int $websiteId
     * @return bool
     */
    private function belongsHere(int $customerId, int $websiteId): bool
    {
        return !$this->accounts->isPerWebsite() || $this->accounts->getWebsiteId($customerId) === $websiteId;
    }

    /**
     * The customer's factors that can answer a second step, switched-off methods included
     *
     * @param int $customerId
     * @return list<FactorInterface>
     */
    private function verificationFactors(int $customerId): array
    {
        return array_values(array_filter(
            $this->factors->listFor($customerId),
            fn (FactorInterface $factor): bool => $this->secondStepFactors->answersASecondStep($factor)
        ));
    }
}
