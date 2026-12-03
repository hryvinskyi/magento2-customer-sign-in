<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\ResourceModel;

use Hryvinskyi\CustomerSignIn\Model\Method\RecoveryMethod;
use Hryvinskyi\CustomerSignIn\Model\Recovery\RecoveryCodeStoreInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Keeps recovery codes as rows of the recovery code table, each tied to the customer's recovery factor
 *
 * Using a code is one conditional update, so the database decides which of two racing requests used it.
 */
class RecoveryCodeStore implements RecoveryCodeStoreInterface
{
    public const TABLE = 'hryvinskyi_customer_sign_in_recovery_code';

    /**
     * @param ResourceConnection $resource
     * @param RowValues $values
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly RowValues $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function replace(int $factorId, array $codeHashes): void
    {
        $connection = $this->resource->getConnection();
        $connection->delete($this->table(), ['factor_id = ?' => $factorId]);
        if ($codeHashes === []) {
            return;
        }
        $connection->insertMultiple($this->table(), array_map(
            static fn (string $hash): array => ['factor_id' => $factorId, 'code_hash' => $hash],
            $codeHashes
        ));
    }

    /**
     * @inheritDoc
     */
    public function unused(int $customerId): array
    {
        $connection = $this->resource->getConnection();
        $rows = $connection->fetchPairs(
            $connection->select()
                ->from(['code' => $this->table()], ['code_id', 'code_hash'])
                ->join(
                    ['factor' => $this->resource->getTableName(FactorStore::TABLE)],
                    'factor.factor_id = code.factor_id',
                    []
                )
                ->where('factor.customer_id = ?', $customerId)
                ->where('factor.method_code = ?', RecoveryMethod::CODE)
                ->where('code.used_at IS NULL')
        );

        $unused = [];
        foreach ($rows as $codeId => $hash) {
            if (is_string($hash)) {
                $unused[(int) $codeId] = $hash;
            }
        }

        return $unused;
    }

    /**
     * @inheritDoc
     */
    public function markUsed(int $codeId, \DateTimeImmutable $now): bool
    {
        return $this->resource->getConnection()->update(
            $this->table(),
            ['used_at' => $this->values->dateTime($now)],
            ['code_id = ?' => $codeId, 'used_at IS NULL']
        ) === 1;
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
