<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Deletes the rows of pending sign-ins started before a moment
 */
class PendingSignInPurge
{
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
     * Delete every pending sign-in started before a moment
     *
     * @param \DateTimeImmutable $before
     * @return int How many were deleted
     */
    public function purge(\DateTimeImmutable $before): int
    {
        $connection = $this->resource->getConnection();

        return $connection->delete(
            $this->resource->getTableName(PendingSignInStore::TABLE),
            ['started_at < ?' => $this->values->dateTime($before)]
        );
    }
}
