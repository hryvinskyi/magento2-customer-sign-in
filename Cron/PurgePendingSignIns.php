<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Cron;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignIn\Model\ResourceModel\PendingSignInPurge;

/**
 * Deletes the pending sign-ins started more than a day ago
 *
 * Every pending sign-in has ended long before then; the row is kept a day so a late entry still finds it closed.
 */
class PurgePendingSignIns
{
    private const KEPT_SECONDS = 86400;

    /**
     * @param PendingSignInPurge $purge
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly PendingSignInPurge $purge,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Cron entry point
     *
     * @return void
     */
    public function execute(): void
    {
        $now = $this->clock->now();
        $this->purge->purge($now->setTimestamp($now->getTimestamp() - self::KEPT_SECONDS));
    }
}
