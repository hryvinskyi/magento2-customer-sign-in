<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Session;

/**
 * The traces a customer's login event leaves in the visitor's session before any session is opened
 *
 * A password check announces the customer's login as soon as the password matches, and what listens to that
 * announcement writes the customer's data into the session and binds the visitor to the customer. When the sign-in
 * then waits for a second step, nobody is signed in, and those traces must not outlive the decision.
 */
interface LoginTracesInterface
{
    /**
     * Erase what the customer's login event wrote, and keep everything else the session holds
     *
     * @param int $customerId
     * @return void
     */
    public function erase(int $customerId): void;
}
