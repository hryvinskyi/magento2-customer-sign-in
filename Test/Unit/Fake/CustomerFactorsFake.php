<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\Data\Factor;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Factors the test enrols by hand, and a second step that is due or not as the test says
 */
class CustomerFactorsFake implements CustomerFactorsInterface
{
    /**
     * @var array<int, FactorInterface>
     */
    private array $factors = [];

    /**
     * @var bool
     */
    public bool $requiresVerification = false;

    /**
     * Give a customer a factor
     *
     * @param int $factorId
     * @param int $customerId
     * @param string $methodCode
     * @return void
     */
    public function add(int $factorId, int $customerId, string $methodCode): void
    {
        $this->factors[$factorId] = new Factor(
            $factorId,
            $customerId,
            $methodCode,
            $methodCode,
            new \DateTimeImmutable('2026-12-01 10:00:00', new \DateTimeZone('UTC'))
        );
    }

    /**
     * @inheritDoc
     */
    public function listFor(int $customerId): array
    {
        return array_values(array_filter(
            $this->factors,
            static fn (FactorInterface $factor): bool => $factor->getCustomerId() === $customerId
        ));
    }

    /**
     * @inheritDoc
     */
    public function get(int $customerId, int $factorId): FactorInterface
    {
        $factor = $this->factors[$factorId] ?? null;
        if ($factor === null || $factor->getCustomerId() !== $customerId) {
            throw new NoSuchEntityException(__('No such factor.'));
        }

        return $factor;
    }

    /**
     * @inheritDoc
     */
    public function requiresVerification(int $customerId): bool
    {
        return $this->requiresVerification;
    }
}
