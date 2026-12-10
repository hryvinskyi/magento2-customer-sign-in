<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;

/**
 * Which of a customer's factors may answer a second step
 */
interface SecondStepFactorsInterface
{
    /**
     * The customer's factor with an id
     *
     * @param int $customerId
     * @param int $factorId
     * @return FactorInterface|null Null when the customer has no factor with this id, another customer's included
     */
    public function customersFactor(int $customerId, int $factorId): ?FactorInterface;

    /**
     * Whether a factor's method can answer a second step: it verifies or recovers
     *
     * A method switched off for the website still answers, so that switching a method off does not lock out the
     * customers who have it. A factor of a method no installed module contributes any more answers nothing.
     *
     * @param FactorInterface $factor
     * @return bool
     */
    public function answersASecondStep(FactorInterface $factor): bool;
}
