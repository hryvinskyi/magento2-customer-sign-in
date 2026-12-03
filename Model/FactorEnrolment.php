<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignIn\Model\Method\RecoveryMethod;
use Hryvinskyi\CustomerSignIn\Model\Notification\FactorChangeNotifierInterface;
use Hryvinskyi\CustomerSignIn\Model\Recovery\RecoverySet;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterfaceFactory;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepRequirementInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Adds and removes factors, with the recovery codes that come and go with the second-step ones
 *
 * The customer's first factor whose method makes a second step due creates the recovery codes in the same
 * transaction; removing the last such factor removes them in the same transaction. Both decide on the customer's
 * factors read with their rows locked inside that transaction, so an enrolment and a removal running at the same
 * moment decide one after the other and never leave a second-step factor without recovery codes. The customer is
 * e-mailed about each factor added or removed once the transaction is committed; the recovery codes that go with the
 * last second-step factor are not announced on their own.
 *
 * While the second-step requirement of the website the request runs on covers a customer, the customer may not
 * remove their last second-step factor; a store administrator and a data-erasure run may. A removal decides on the
 * customer's factors read with their rows locked, inside the transaction that deletes: two removals running at the
 * same moment decide one after the other, so together they cannot take the customer's last second step either.
 */
class FactorEnrolment implements FactorEnrolmentInterface
{
    private const MAX_LABEL_LENGTH = 128;

    /**
     * @param CustomerFactorsInterface $factors
     * @param FactorStoreInterface $store
     * @param SignInMethodPoolInterface $methods
     * @param RecoverySet $recoverySet
     * @param TransactionInterface $transaction
     * @param FactorChangeNotifierInterface $notifier
     * @param CurrentWebsiteInterface $website
     * @param UtcClockInterface $clock
     * @param EnrolmentResultInterfaceFactory $results
     * @param SecondStepRequirementInterface $requirement
     */
    public function __construct(
        private readonly CustomerFactorsInterface $factors,
        private readonly FactorStoreInterface $store,
        private readonly SignInMethodPoolInterface $methods,
        private readonly RecoverySet $recoverySet,
        private readonly TransactionInterface $transaction,
        private readonly FactorChangeNotifierInterface $notifier,
        private readonly CurrentWebsiteInterface $website,
        private readonly UtcClockInterface $clock,
        private readonly EnrolmentResultInterfaceFactory $results,
        private readonly SecondStepRequirementInterface $requirement
    ) {
    }

    /**
     * @inheritDoc
     */
    public function enrol(
        int $customerId,
        string $methodCode,
        string $label,
        FactorDataWriterInterface $writer
    ): EnrolmentResultInterface {
        $method = $this->enrollableMethod($methodCode);
        $label = $this->validLabel($label);
        $now = $this->clock->now();
        $enforces = $this->hasRole($method, SignInRole::Enforcement);

        /** @var array{FactorInterface, list<string>|null} $enrolled */
        $enrolled = $this->transaction->run(
            function () use ($customerId, $methodCode, $label, $writer, $now, $enforces): array {
                $createsRecoveryCodes = $enforces
                    && $this->secondStepFactorIds($this->store->listLockedFor($customerId)) === [];
                $factor = $this->store->add($customerId, $methodCode, $label, $now);
                $writer->write($factor);

                return [$factor, $createsRecoveryCodes ? $this->recoverySet->create($customerId, $now) : null];
            }
        );
        [$factor, $recoveryCodes] = $enrolled;
        $this->notifier->added($factor);

        return $this->results->create(['factor' => $factor, 'recoveryCodes' => $recoveryCodes]);
    }

    /**
     * @inheritDoc
     */
    public function remove(int $customerId, int $factorId, RemovalActor $actor): void
    {
        $factor = $this->factors->get($customerId, $factorId);
        if ($factor->getMethodCode() === RecoveryMethod::CODE) {
            throw new SignInRefusedException(
                __('Recovery codes go with your last second-step method. You cannot remove them on their own.')
            );
        }

        $this->transaction->run(function () use ($customerId, $factorId, $actor): void {
            $factors = $this->store->listLockedFor($customerId);
            $secondStep = $this->secondStepFactorIds($factors);
            if ($actor === RemovalActor::Customer
                && $secondStep === [$factorId]
                && $this->requirement->covers($customerId, $this->website->getId())
            ) {
                throw new SignInRefusedException(
                    __('Your store requires a second sign-in step. Add another method before you remove this one.')
                );
            }

            $this->store->delete([$factorId]);
            if (array_diff($secondStep, [$factorId]) === []) {
                $this->store->delete($this->recoveryFactorIds($factors));
            }
        });
        $this->notifier->removed($factor, $actor);
    }

    /**
     * @inheritDoc
     */
    public function removeAll(int $customerId, RemovalActor $actor): void
    {
        $factors = [];
        $this->transaction->run(function () use ($customerId, &$factors): void {
            $factors = $this->store->listLockedFor($customerId);
            if ($factors === []) {
                return;
            }
            $this->store->delete(array_map(
                static fn (FactorInterface $factor): int => $factor->getFactorId(),
                $factors
            ));
        });
        foreach ($factors as $factor) {
            if ($factor->getMethodCode() !== RecoveryMethod::CODE) {
                $this->notifier->removed($factor, $actor);
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function markUsed(int $factorId): void
    {
        $this->store->markUsed($factorId, $this->clock->now());
    }

    /**
     * The method a factor may be enrolled for on the current website
     *
     * @param string $methodCode
     * @return SignInMethodInterface
     * @throws SignInRefusedException When the method is unknown, can neither sign in nor verify, or is switched off
     */
    private function enrollableMethod(string $methodCode): SignInMethodInterface
    {
        try {
            $method = $this->methods->get($methodCode);
        } catch (NoSuchEntityException) {
            throw new SignInRefusedException(__('This sign-in method is not available.'));
        }
        if (!$this->hasRole($method, SignInRole::SignIn) && !$this->hasRole($method, SignInRole::Verification)) {
            throw new SignInRefusedException(__('This sign-in method is not available.'));
        }
        if (!$method->isEnabled($this->website->getId())) {
            throw new SignInRefusedException(__('This sign-in method is not available.'));
        }

        return $method;
    }

    /**
     * A label without its surrounding spaces, refused when it is empty or too long
     *
     * @param string $label
     * @return string
     * @throws SignInRefusedException
     */
    private function validLabel(string $label): string
    {
        $label = trim($label);
        if ($label === '') {
            throw new SignInRefusedException(__('Give the sign-in method a name.'));
        }
        if (mb_strlen($label) > self::MAX_LABEL_LENGTH) {
            throw new SignInRefusedException(
                __('The name of a sign-in method can be at most %1 characters long.', self::MAX_LABEL_LENGTH)
            );
        }

        return $label;
    }

    /**
     * The ids of the recovery factors among a customer's factors
     *
     * @param list<FactorInterface> $factors
     * @return list<int>
     */
    private function recoveryFactorIds(array $factors): array
    {
        $ids = [];
        foreach ($factors as $factor) {
            if ($factor->getMethodCode() === RecoveryMethod::CODE) {
                $ids[] = $factor->getFactorId();
            }
        }

        return $ids;
    }

    /**
     * The ids of the factors, among a customer's factors, whose method makes a second step due
     *
     * A factor whose method no installed module contributes any more makes none.
     *
     * @param list<FactorInterface> $factors
     * @return list<int>
     */
    private function secondStepFactorIds(array $factors): array
    {
        $methods = $this->methods->all();
        $ids = [];
        foreach ($factors as $factor) {
            $method = $methods[$factor->getMethodCode()] ?? null;
            if ($method !== null && $this->hasRole($method, SignInRole::Enforcement)) {
                $ids[] = $factor->getFactorId();
            }
        }

        return $ids;
    }

    /**
     * Whether a method has a role
     *
     * @param SignInMethodInterface $method
     * @param SignInRole $role
     * @return bool
     */
    private function hasRole(SignInMethodInterface $method, SignInRole $role): bool
    {
        return in_array($role, $method->getRoles(), true);
    }
}
