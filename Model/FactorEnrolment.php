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
use Hryvinskyi\CustomerSignIn\Model\Recovery\RecoverySet;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterfaceFactory;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\FactorChangeListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDetailsProviderInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepRequirementInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;

/**
 * Adds and removes factors, with the recovery codes that come and go with the second-step ones
 *
 * The customer's first factor whose method makes a second step due creates the recovery codes in the same
 * transaction; removing the last such factor removes them in the same transaction. Both decide on the customer's
 * factors read with their rows locked inside that transaction, so an enrolment and a removal running at the same
 * moment decide one after the other and never leave a second-step factor without recovery codes. The store's
 * factor-change listeners are told about each factor added or removed once the enrolment's transaction is written,
 * with the factor's details; a removed factor's details are read inside the transaction, before its method's data is
 * deleted. The transaction nests inside one the caller holds open, so the listeners then run before the caller
 * commits, and a rollback there leaves their notice about a change that did not happen. The recovery codes that go
 * with the last second-step factor are not announced on their own.
 *
 * Before an enrolment writes anything, its validator asks the store's enrolment admissions and checks the method and
 * the name; a refusal throws.
 *
 * While the second-step requirement of the website the request runs on covers a customer, the customer may not
 * remove their last second-step factor; a store administrator and a data-erasure run may. A removal decides on the
 * customer's factors read with their rows locked, inside the transaction that deletes: two removals running at the
 * same moment decide one after the other, so together they cannot take the customer's last second step either.
 */
class FactorEnrolment implements FactorEnrolmentInterface
{
    /**
     * @param CustomerFactorsInterface $factors
     * @param FactorStoreInterface $store
     * @param SignInMethodPoolInterface $methods
     * @param RecoverySet $recoverySet
     * @param TransactionInterface $transaction
     * @param FactorChangeListenerInterface $listeners
     * @param FactorDetailsProviderInterface $details
     * @param EnrolmentValidatorInterface $validator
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
        private readonly FactorChangeListenerInterface $listeners,
        private readonly FactorDetailsProviderInterface $details,
        private readonly EnrolmentValidatorInterface $validator,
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
        $method = $this->validator->enrollableMethod($customerId, $methodCode);
        $label = $this->validator->validLabel($label);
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
        $this->listeners->added($factor, $this->details->detailsOf($factor));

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

        /** @var array<string, string> $details */
        $details = $this->transaction->run(function () use ($customerId, $factorId, $actor, $factor): array {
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

            $details = $this->details->detailsOf($factor);
            $this->store->delete([$factorId]);
            if (array_diff($secondStep, [$factorId]) === []) {
                $this->store->delete($this->recoveryFactorIds($factors));
            }

            return $details;
        });
        $this->listeners->removed($factor, $actor, $details);
    }

    /**
     * @inheritDoc
     */
    public function removeAll(int $customerId, RemovalActor $actor): void
    {
        /** @var list<array{FactorInterface, array<string, string>}> $removed */
        $removed = $this->transaction->run(function () use ($customerId): array {
            $factors = $this->store->listLockedFor($customerId);
            if ($factors === []) {
                return [];
            }
            $removed = [];
            foreach ($factors as $factor) {
                if ($factor->getMethodCode() !== RecoveryMethod::CODE) {
                    $removed[] = [$factor, $this->details->detailsOf($factor)];
                }
            }
            $this->store->delete(array_map(
                static fn (FactorInterface $factor): int => $factor->getFactorId(),
                $factors
            ));

            return $removed;
        });
        foreach ($removed as [$factor, $details]) {
            $this->listeners->removed($factor, $actor, $details);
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
