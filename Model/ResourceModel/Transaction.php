<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\ResourceModel;

use Hryvinskyi\CustomerSignIn\Model\TransactionInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * A transaction on the default database connection, the one the engine's tables live on
 *
 * Inside a transaction someone else opened, this one is nested: its commit and rollback take effect when the outer
 * one ends.
 */
class Transaction implements TransactionInterface
{
    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function run(\Closure $work): mixed
    {
        $connection = $this->resource->getConnection();
        $connection->beginTransaction();
        try {
            $result = $work();
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $result;
    }
}
