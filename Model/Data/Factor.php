<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Data;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;

/**
 * One factor as its row holds it
 */
class Factor implements FactorInterface
{
    /**
     * @param int $factorId
     * @param int $customerId
     * @param string $methodCode
     * @param string $label
     * @param \DateTimeImmutable $createdAt
     * @param \DateTimeImmutable|null $lastUsedAt
     */
    public function __construct(
        private readonly int $factorId,
        private readonly int $customerId,
        private readonly string $methodCode,
        private readonly string $label,
        private readonly \DateTimeImmutable $createdAt,
        private readonly ?\DateTimeImmutable $lastUsedAt = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getFactorId(): int
    {
        return $this->factorId;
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
    public function getMethodCode(): string
    {
        return $this->methodCode;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @inheritDoc
     */
    public function getLastUsedAt(): ?\DateTimeImmutable
    {
        return $this->lastUsedAt;
    }
}
