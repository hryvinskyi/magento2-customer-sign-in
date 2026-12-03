<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * A customer's factors, and whether one of them makes a second step due
 *
 * A factor makes the second step due when its method has the Enforcement role, whether the method is switched on
 * or not: switching a method off never lowers the protection of a customer who has it. A factor of a method no
 * installed module contributes any more makes nothing due, because nothing could answer it.
 */
class CustomerFactors implements CustomerFactorsInterface
{
    /**
     * @param FactorStoreInterface $store
     * @param SignInMethodPoolInterface $methods
     */
    public function __construct(
        private readonly FactorStoreInterface $store,
        private readonly SignInMethodPoolInterface $methods
    ) {
    }

    /**
     * @inheritDoc
     */
    public function listFor(int $customerId): array
    {
        return $this->store->listFor($customerId);
    }

    /**
     * @inheritDoc
     */
    public function get(int $customerId, int $factorId): FactorInterface
    {
        $factor = $this->store->find($customerId, $factorId);
        if ($factor === null) {
            throw new NoSuchEntityException(__('The sign-in method you asked for does not exist.'));
        }

        return $factor;
    }

    /**
     * @inheritDoc
     */
    public function requiresVerification(int $customerId): bool
    {
        $methods = $this->methods->all();
        foreach ($this->store->listFor($customerId) as $factor) {
            $method = $methods[$factor->getMethodCode()] ?? null;
            if ($method !== null && in_array(SignInRole::Enforcement, $method->getRoles(), true)) {
                return true;
            }
        }

        return false;
    }
}
