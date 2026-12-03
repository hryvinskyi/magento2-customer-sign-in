<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Session;

/**
 * Opens a customer's storefront session once their identity is proven
 */
interface SessionOpenerInterface
{
    /**
     * Sign the customer in under a new session id, and record the sign-in as one that proved identity
     *
     * @param int $customerId
     * @return void
     */
    public function open(int $customerId): void;
}
