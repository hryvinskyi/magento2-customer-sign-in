<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\Clock\Api\UtcClockInterface;

/**
 * A UTC clock the test moves by hand
 */
class ClockFake implements UtcClockInterface
{
    /**
     * @param \DateTimeImmutable $now
     */
    public function __construct(public \DateTimeImmutable $now)
    {
    }

    /**
     * Move the clock forward
     *
     * @param int $seconds
     * @return void
     */
    public function advance(int $seconds): void
    {
        $this->now = $this->now->setTimestamp($this->now->getTimestamp() + $seconds);
    }

    /**
     * @inheritDoc
     */
    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
