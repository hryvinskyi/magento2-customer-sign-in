<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

/**
 * The customer's budget of failed second-step entries, read for a website
 */
interface VerifyFailureLimitInterface
{
    /**
     * How many failed second-step entries a customer may make within an hour, across pending sign-ins
     *
     * @param int $websiteId
     * @return int At least one
     */
    public function verifyFailuresPerHour(int $websiteId): int;
}
