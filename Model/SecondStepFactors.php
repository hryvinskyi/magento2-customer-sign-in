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
 * Finds a customer's factors and the roles of their methods in the method pool
 */
class SecondStepFactors implements SecondStepFactorsInterface
{
    /**
     * @param CustomerFactorsInterface $factors
     * @param SignInMethodPoolInterface $methods
     */
    public function __construct(
        private readonly CustomerFactorsInterface $factors,
        private readonly SignInMethodPoolInterface $methods
    ) {
    }

    /**
     * @inheritDoc
     */
    public function customersFactor(int $customerId, int $factorId): ?FactorInterface
    {
        try {
            return $this->factors->get($customerId, $factorId);
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    /**
     * @inheritDoc
     */
    public function answersASecondStep(FactorInterface $factor): bool
    {
        try {
            $roles = $this->methods->get($factor->getMethodCode())->getRoles();
        } catch (NoSuchEntityException) {
            return false;
        }

        return in_array(SignInRole::Verification, $roles, true) || in_array(SignInRole::Recovery, $roles, true);
    }
}
