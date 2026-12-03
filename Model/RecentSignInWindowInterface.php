<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

/**
 * How long a sign-in that proved identity counts as recent, read for a website
 */
interface RecentSignInWindowInterface
{
    /**
     * How long after a sign-in that proved identity the customer may still change their sign-in methods
     *
     * @param int $websiteId
     * @return int Seconds, at least one minute
     */
    public function recentSignInWindowSeconds(int $websiteId): int;
}
