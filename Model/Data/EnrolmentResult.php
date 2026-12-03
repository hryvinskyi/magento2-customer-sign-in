<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Data;

use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;

/**
 * The factor an enrolment created, and the recovery codes created with it
 */
class EnrolmentResult implements EnrolmentResultInterface
{
    /**
     * @param FactorInterface $factor
     * @param list<string>|null $recoveryCodes
     */
    public function __construct(
        private readonly FactorInterface $factor,
        private readonly ?array $recoveryCodes = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getFactor(): FactorInterface
    {
        return $this->factor;
    }

    /**
     * @inheritDoc
     */
    public function getRecoveryCodes(): ?array
    {
        return $this->recoveryCodes;
    }
}
