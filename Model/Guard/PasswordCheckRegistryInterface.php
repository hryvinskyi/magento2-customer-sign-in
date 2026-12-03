<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Guard;

/**
 * What the current request has learned about customer passwords: whose password it verified, and whether it parked
 * a sign-in instead of opening a session
 *
 * The record lives for one request only and starts empty in the next.
 */
interface PasswordCheckRegistryInterface
{
    /**
     * Note that the customer's password was just verified
     *
     * @param int $customerId
     * @return void
     */
    public function record(int $customerId): void;

    /**
     * Whether the customer's password was verified in this request
     *
     * @param int $customerId
     * @return bool
     */
    public function wasChecked(int $customerId): bool;

    /**
     * Note that a password sign-in of this request was parked as a pending sign-in
     *
     * @return void
     */
    public function markParked(): void;
}
