<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;

/**
 * Where the customers' factors are kept
 */
interface FactorStoreInterface
{
    /**
     * Keep a new factor
     *
     * @param int $customerId
     * @param string $methodCode
     * @param string $label
     * @param \DateTimeImmutable $now
     * @return FactorInterface The factor with its new id
     */
    public function add(int $customerId, string $methodCode, string $label, \DateTimeImmutable $now): FactorInterface;

    /**
     * Get a customer's factors, oldest first
     *
     * @param int $customerId
     * @return list<FactorInterface>
     */
    public function listFor(int $customerId): array;

    /**
     * Get a customer's factors, oldest first, locking their rows until the running transaction ends
     *
     * Called inside a transaction, so that a decision taken on the factors holds until that transaction ends: another
     * transaction that asks for the same customer's factors this way waits until then, and reads what it left. The
     * customer is held as well, so this holds for a customer who has no factor yet.
     *
     * @param int $customerId
     * @return list<FactorInterface>
     */
    public function listLockedFor(int $customerId): array;

    /**
     * Find one factor of a customer
     *
     * @param int $customerId
     * @param int $factorId
     * @return FactorInterface|null Null when the customer has no factor of that id
     */
    public function find(int $customerId, int $factorId): ?FactorInterface;

    /**
     * Delete factors, with every row of theirs a foreign key ties to them
     *
     * @param list<int> $factorIds
     * @return void
     */
    public function delete(array $factorIds): void;

    /**
     * Record the moment a factor finished a sign-in
     *
     * @param int $factorId
     * @param \DateTimeImmutable $now
     * @return void
     */
    public function markUsed(int $factorId, \DateTimeImmutable $now): void;
}
