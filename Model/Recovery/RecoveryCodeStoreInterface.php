<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Recovery;

/**
 * Where the keyed hashes of the recovery codes are kept
 */
interface RecoveryCodeStoreInterface
{
    /**
     * Replace every code of a recovery factor with new ones
     *
     * @param int $factorId
     * @param list<string> $codeHashes
     * @return void
     */
    public function replace(int $factorId, array $codeHashes): void;

    /**
     * Get the customer's unused codes
     *
     * @param int $customerId
     * @return array<int, string> Keyed hashes by code id
     */
    public function unused(int $customerId): array;

    /**
     * Use a code, unless it was used already
     *
     * @param int $codeId
     * @param \DateTimeImmutable $now
     * @return bool False when it was used before, by this request or another
     */
    public function markUsed(int $codeId, \DateTimeImmutable $now): bool;
}
