<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

/**
 * Runs work as one database transaction
 */
interface TransactionInterface
{
    /**
     * Run work, committing what it wrote when it returns and rolling all of it back when it throws
     *
     * The commit has happened by the time this returns, so whatever follows sees the work done.
     *
     * @template T
     * @param \Closure $work
     * @phpstan-param \Closure(): T $work
     * @return T
     * @throws \Throwable Whatever the work threw, after the rollback
     */
    public function run(\Closure $work): mixed;
}
