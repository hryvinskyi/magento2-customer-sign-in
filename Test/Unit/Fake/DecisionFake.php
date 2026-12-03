<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\RateLimit\Api\Data\RateLimitDecisionInterface;

/**
 * A rate limit decision as the fake limiter makes it
 */
class DecisionFake implements RateLimitDecisionInterface
{
    /**
     * @param int $granted
     * @param int|null $remaining
     */
    public function __construct(
        private readonly int $granted,
        private readonly ?int $remaining
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getGranted(): int
    {
        return $this->granted;
    }

    /**
     * @inheritDoc
     */
    public function getRemaining(): ?int
    {
        return $this->remaining;
    }

    /**
     * @inheritDoc
     */
    public function getRetryAfter(): int
    {
        return 0;
    }
}
