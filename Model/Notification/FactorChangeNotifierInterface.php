<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Notification;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;

/**
 * Tells a customer that their sign-in methods changed
 *
 * Called once a change is committed. A notice that cannot be delivered never undoes the change and never fails the
 * caller.
 */
interface FactorChangeNotifierInterface
{
    /**
     * A factor was added
     *
     * @param FactorInterface $factor
     * @return void
     */
    public function added(FactorInterface $factor): void;

    /**
     * A factor was removed
     *
     * A removal a data-erasure run made is not told to the customer.
     *
     * @param FactorInterface $factor
     * @param RemovalActor $actor
     * @return void
     */
    public function removed(FactorInterface $factor, RemovalActor $actor): void;

    /**
     * One of the customer's recovery codes was used to sign in
     *
     * @param int $customerId
     * @return void
     */
    public function recoveryCodeUsed(int $customerId): void;
}
