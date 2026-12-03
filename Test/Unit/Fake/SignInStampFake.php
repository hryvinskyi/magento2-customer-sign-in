<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\Session\SignInStampInterface;

/**
 * The sign-in stamp of one session, kept in memory
 */
class SignInStampFake implements SignInStampInterface
{
    /**
     * @var int|null
     */
    public ?int $customerId = null;

    /**
     * @var \DateTimeImmutable|null
     */
    public ?\DateTimeImmutable $at = null;

    /**
     * @inheritDoc
     */
    public function record(int $customerId, \DateTimeImmutable $at): void
    {
        $this->customerId = $customerId;
        $this->at = $at;
    }

    /**
     * @inheritDoc
     */
    public function customerId(): ?int
    {
        return $this->customerId;
    }

    /**
     * @inheritDoc
     */
    public function recordedAt(): ?\DateTimeImmutable
    {
        return $this->at;
    }

    /**
     * @inheritDoc
     */
    public function clear(): void
    {
        $this->customerId = null;
        $this->at = null;
    }
}
