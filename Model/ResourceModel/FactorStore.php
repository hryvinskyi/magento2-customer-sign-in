<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\ResourceModel;

use Hryvinskyi\CustomerSignIn\Model\FactorStoreInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterfaceFactory;
use Magento\Framework\App\ResourceConnection;

/**
 * Keeps factors as rows of the factor table
 *
 * Rows that belong to a factor (its recovery codes, a method's own data) are tied to it by foreign keys that delete
 * them with it. Times are UTC date-times, to the second.
 */
class FactorStore implements FactorStoreInterface
{
    public const TABLE = 'hryvinskyi_customer_sign_in_factor';

    /**
     * The platform's table of customer records
     */
    private const CUSTOMER_TABLE = 'customer_entity';

    /**
     * @param ResourceConnection $resource
     * @param FactorInterfaceFactory $factors
     * @param RowValues $values
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly FactorInterfaceFactory $factors,
        private readonly RowValues $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function add(int $customerId, string $methodCode, string $label, \DateTimeImmutable $now): FactorInterface
    {
        $connection = $this->resource->getConnection();
        $connection->insert($this->table(), [
            'customer_id' => $customerId,
            'method_code' => $methodCode,
            'label' => $label,
            'created_at' => $this->values->dateTime($now),
        ]);

        return $this->factors->create([
            'factorId' => $this->values->insertedId($connection),
            'customerId' => $customerId,
            'methodCode' => $methodCode,
            'label' => $label,
            'createdAt' => $this->values->moment($this->values->dateTime($now)),
            'lastUsedAt' => null,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function listFor(int $customerId): array
    {
        return $this->customersFactors($customerId, false);
    }

    /**
     * @inheritDoc
     */
    public function listLockedFor(int $customerId): array
    {
        $this->holdCustomer($customerId);

        return $this->customersFactors($customerId, true);
    }

    /**
     * Lock the customer's own record until the running transaction ends
     *
     * The record exists whether or not the customer has a factor, so two requests for a customer with no factor yet
     * wait for each other here instead of both locking the empty range of factor rows and then deadlocking on their
     * inserts.
     *
     * @param int $customerId
     * @return void
     */
    private function holdCustomer(int $customerId): void
    {
        $connection = $this->resource->getConnection();
        $connection->fetchCol(
            $connection->select()
                ->from($this->resource->getTableName(self::CUSTOMER_TABLE), ['entity_id'])
                ->where('entity_id = ?', $customerId)
                ->forUpdate(true)
        );
    }

    /**
     * A customer's factors, oldest first
     *
     * @param int $customerId
     * @param bool $lock Whether to lock their rows until the running transaction ends
     * @return list<FactorInterface>
     */
    private function customersFactors(int $customerId, bool $lock): array
    {
        $connection = $this->resource->getConnection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->table())
                ->where('customer_id = ?', $customerId)
                ->order(['created_at ASC', 'factor_id ASC'])
                ->forUpdate($lock)
        );

        $factors = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $factors[] = $this->factor($row);
            }
        }

        return $factors;
    }

    /**
     * @inheritDoc
     */
    public function find(int $customerId, int $factorId): ?FactorInterface
    {
        $connection = $this->resource->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->table())
                ->where('factor_id = ?', $factorId)
                ->where('customer_id = ?', $customerId)
        );

        return is_array($row) ? $this->factor($row) : null;
    }

    /**
     * @inheritDoc
     */
    public function delete(array $factorIds): void
    {
        if ($factorIds === []) {
            return;
        }
        $this->resource->getConnection()->delete($this->table(), ['factor_id IN (?)' => $factorIds]);
    }

    /**
     * @inheritDoc
     */
    public function markUsed(int $factorId, \DateTimeImmutable $now): void
    {
        $this->resource->getConnection()->update(
            $this->table(),
            ['last_used_at' => $this->values->dateTime($now)],
            ['factor_id = ?' => $factorId]
        );
    }

    /**
     * The factor a row makes
     *
     * @param array<mixed> $row
     * @return FactorInterface
     */
    private function factor(array $row): FactorInterface
    {
        $lastUsedAt = $row['last_used_at'] ?? null;

        return $this->factors->create([
            'factorId' => (int) $this->values->text($row, 'factor_id'),
            'customerId' => (int) $this->values->text($row, 'customer_id'),
            'methodCode' => $this->values->text($row, 'method_code'),
            'label' => $this->values->text($row, 'label'),
            'createdAt' => $this->values->moment($this->values->text($row, 'created_at')),
            'lastUsedAt' => $lastUsedAt === null
                ? null
                : $this->values->moment($this->values->text($row, 'last_used_at')),
        ]);
    }

    /**
     * The table's name, with the installation's table prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
