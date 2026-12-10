<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

/**
 * The limits of a pending sign-in, read for the website it was started on
 */
interface PendingSignInLimitsInterface
{
    /**
     * How long a pending sign-in lives, at least one minute and at most a day
     *
     * @param int $websiteId
     * @return int Seconds
     */
    public function pendingLifetimeSeconds(int $websiteId): int;

    /**
     * How many second-step entries a pending sign-in allows, at least one
     *
     * @param int $websiteId
     * @return int
     */
    public function pendingAttempts(int $websiteId): int;
}
