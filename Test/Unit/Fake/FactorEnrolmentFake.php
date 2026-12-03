<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;

/**
 * Records the factors marked used; nothing else of an enrolment is expected of it
 */
class FactorEnrolmentFake implements FactorEnrolmentInterface
{
    /**
     * @var list<int>
     */
    public array $markedUsed = [];

    /**
     * @inheritDoc
     */
    public function enrol(
        int $customerId,
        string $methodCode,
        string $label,
        FactorDataWriterInterface $writer
    ): EnrolmentResultInterface {
        throw new \LogicException('Not expected in this test.');
    }

    /**
     * @inheritDoc
     */
    public function remove(int $customerId, int $factorId, RemovalActor $actor): void
    {
        throw new \LogicException('Not expected in this test.');
    }

    /**
     * @inheritDoc
     */
    public function removeAll(int $customerId, RemovalActor $actor): void
    {
        throw new \LogicException('Not expected in this test.');
    }

    /**
     * @inheritDoc
     */
    public function markUsed(int $factorId): void
    {
        $this->markedUsed[] = $factorId;
    }
}
