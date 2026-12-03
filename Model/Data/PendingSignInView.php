<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Data;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterface;

/**
 * What a page shows of the current session's pending sign-in
 */
class PendingSignInView implements PendingSignInInterface
{
    /**
     * @param int $customerId
     * @param int $websiteId
     * @param string $firstMethodCode
     * @param \DateTimeImmutable $startedAt
     * @param int $attemptsLeft
     * @param list<FactorInterface> $verificationFactors
     * @param int $failedAttempts
     */
    public function __construct(
        private readonly int $customerId,
        private readonly int $websiteId,
        private readonly string $firstMethodCode,
        private readonly \DateTimeImmutable $startedAt,
        private readonly int $attemptsLeft,
        private readonly array $verificationFactors,
        private readonly int $failedAttempts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    /**
     * @inheritDoc
     */
    public function getWebsiteId(): int
    {
        return $this->websiteId;
    }

    /**
     * @inheritDoc
     */
    public function getFirstMethodCode(): string
    {
        return $this->firstMethodCode;
    }

    /**
     * @inheritDoc
     */
    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    /**
     * @inheritDoc
     */
    public function getAttemptsLeft(): int
    {
        return $this->attemptsLeft;
    }

    /**
     * @inheritDoc
     */
    public function getFailedAttempts(): int
    {
        return $this->failedAttempts;
    }

    /**
     * @inheritDoc
     */
    public function getVerificationFactors(): array
    {
        return $this->verificationFactors;
    }
}
