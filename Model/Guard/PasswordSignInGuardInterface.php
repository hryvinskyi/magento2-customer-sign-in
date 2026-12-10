<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Guard;

/**
 * Keeps a customer's password from granting access on its own when their sign-ins need a second step
 *
 * It acts only after a password check in the same request, and a registration counts as one, since the person set
 * the password in that request. A session or token handed out without one (an administrator signed in as the
 * customer, a switch of store view) is none of its business.
 */
interface PasswordSignInGuardInterface
{
    /**
     * Whether the customer's password was verified in this request and their sign-ins need a second step
     *
     * @param int $customerId
     * @return bool
     */
    public function isSecondStepDue(int $customerId): bool;

    /**
     * Turn the customer's password sign-in into a pending sign-in that waits for the second step
     *
     * @param int $customerId
     * @return void
     */
    public function park(int $customerId): void;

    /**
     * Note that a session was opened for the customer
     *
     * It is stamped as a sign-in that proved identity when the customer's password was verified in this request.
     *
     * @param int $customerId
     * @return void
     */
    public function opened(int $customerId): void;
}
