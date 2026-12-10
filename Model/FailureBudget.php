<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;
use Hryvinskyi\RateLimit\Api\RuleRateLimiterInterface;

/**
 * Keeps the customer's hourly budget of failed second-step entries with the store's rate limiter
 */
class FailureBudget implements FailureBudgetInterface
{
    private const BUCKET = 'customer_sign_in_verify';
    private const WINDOW_SECONDS = 3600;

    /**
     * @param RuleRateLimiterInterface $limiter
     * @param RateLimitRuleFactoryInterface $rules
     * @param VerifyFailureLimitInterface $settings
     */
    public function __construct(
        private readonly RuleRateLimiterInterface $limiter,
        private readonly RateLimitRuleFactoryInterface $rules,
        private readonly VerifyFailureLimitInterface $settings
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isSpent(int $customerId, int $websiteId): bool
    {
        return $this->limiter->consume($this->rule($websiteId), (string) $customerId, 0)->getRemaining() === 0;
    }

    /**
     * @inheritDoc
     */
    public function countFailure(int $customerId, int $websiteId): void
    {
        $this->limiter->consume($this->rule($websiteId), (string) $customerId, 1);
    }

    /**
     * The budget's rule for a website
     *
     * @param int $websiteId
     * @return RateLimitRuleInterface
     */
    private function rule(int $websiteId): RateLimitRuleInterface
    {
        return $this->rules->create(
            RateLimitRuleInterface::SLIDING_WINDOW,
            self::BUCKET,
            $this->settings->verifyFailuresPerHour($websiteId),
            self::WINDOW_SECONDS
        );
    }
}
