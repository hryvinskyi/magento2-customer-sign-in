<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

/**
 * A customer's hourly budget of failed second-step entries, across pending sign-ins
 *
 * The budget is a sliding window of an hour per customer, as large as the website allows. Reading it counts
 * nothing; only failures count.
 */
interface FailureBudgetInterface
{
    /**
     * Whether the customer's failed entries within the last hour reached what the website allows
     *
     * When the counters cannot be read, the budget is not spent: the entries of each pending sign-in still bound the
     * checks exactly.
     *
     * @param int $customerId
     * @param int $websiteId The website the pending sign-in was started on
     * @return bool
     */
    public function isSpent(int $customerId, int $websiteId): bool;

    /**
     * Count one failed entry of the customer
     *
     * @param int $customerId
     * @param int $websiteId The website the pending sign-in was started on
     * @return void
     */
    public function countFailure(int $customerId, int $websiteId): void;
}
