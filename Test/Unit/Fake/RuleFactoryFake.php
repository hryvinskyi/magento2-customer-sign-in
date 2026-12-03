<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\RateLimit\Api\Data\RateLimitRuleInterface;
use Hryvinskyi\RateLimit\Api\RateLimitRuleFactoryInterface;

/**
 * Creates rate limit rules as plain values
 */
class RuleFactoryFake implements RateLimitRuleFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function create(string $policy, string $bucket, int $limit, int $windowSeconds): RateLimitRuleInterface
    {
        return new class ($policy, $bucket, $limit, $windowSeconds) implements RateLimitRuleInterface {
            /**
             * @param string $policy
             * @param string $bucket
             * @param int $limit
             * @param int $windowSeconds
             */
            public function __construct(
                private readonly string $policy,
                private readonly string $bucket,
                private readonly int $limit,
                private readonly int $windowSeconds
            ) {
            }

            /**
             * @inheritDoc
             */
            public function getPolicy(): string
            {
                return $this->policy;
            }

            /**
             * @inheritDoc
             */
            public function getBucket(): string
            {
                return $this->bucket;
            }

            /**
             * @inheritDoc
             */
            public function getLimit(): int
            {
                return $this->limit;
            }

            /**
             * @inheritDoc
             */
            public function getWindowSeconds(): int
            {
                return $this->windowSeconds;
            }
        };
    }
}
