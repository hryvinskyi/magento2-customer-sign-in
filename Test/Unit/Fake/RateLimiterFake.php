<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\RateLimit\Api\Data\RateLimitDecisionInterface;
use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;

/**
 * An exact sliding window: what was granted in the last `windowSeconds` seconds of the clock counts against the limit
 *
 * Only the sliding window policy is answered, so a rule that names another policy fails the test. The test can make
 * the counters fail open, as the real limiter does when its cache cannot be used: everything is granted, nothing is
 * counted and `remaining` is null.
 */
class RateLimiterFake implements RuleRateLimiterInterface
{
    /**
     * @var array<string, list<int>> Moments of each grant, by bucket and subject
     */
    private array $grants = [];

    /**
     * @var bool
     */
    public bool $failOpen = false;

    /**
     * @param ClockFake $clock
     */
    public function __construct(private readonly ClockFake $clock)
    {
    }

    /**
     * Count grants a subject got earlier
     *
     * @param string $bucket
     * @param string $subject
     * @param int $count
     * @return void
     */
    public function spend(string $bucket, string $subject, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->grants[$bucket . '|' . $subject][] = $this->clock->now()->getTimestamp();
        }
    }

    /**
     * Count every grant of a subject so far, whatever its moment
     *
     * @param string $bucket
     * @param string $subject
     * @return int
     */
    public function counted(string $bucket, string $subject): int
    {
        return count($this->grants[$bucket . '|' . $subject] ?? []);
    }

    /**
     * @inheritDoc
     */
    public function consume(
        RateLimitRuleInterface $rule,
        string $subject,
        int $requested = 1
    ): RateLimitDecisionInterface {
        if ($rule->getPolicy() !== RateLimitRuleInterface::SLIDING_WINDOW) {
            throw new \LogicException('Only the sliding window is expected.');
        }
        if ($this->failOpen || $rule->getLimit() === 0) {
            return new DecisionFake($requested, null);
        }
        $key = $rule->getBucket() . '|' . $subject;
        $now = $this->clock->now()->getTimestamp();
        $inWindow = array_filter(
            $this->grants[$key] ?? [],
            static fn (int $moment): bool => $moment > $now - $rule->getWindowSeconds()
        );
        $left = max(0, $rule->getLimit() - count($inWindow));
        $granted = min($requested, $left);
        for ($i = 0; $i < $granted; $i++) {
            $this->grants[$key][] = $now;
        }

        return new DecisionFake($granted, $left - $granted);
    }
}
