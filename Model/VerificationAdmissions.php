<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\VerificationAdmissionInterface;

/**
 * Asks every verification admission a store contributes, in order; the first refusal is the answer
 */
class VerificationAdmissions implements VerificationAdmissionInterface
{
    /**
     * @param array $admissions
     * @phpstan-param array<string, VerificationAdmissionInterface> $admissions
     */
    public function __construct(
        private readonly array $admissions = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function refusal(int $customerId, int $websiteId): ?RefusalReason
    {
        foreach ($this->admissions as $admission) {
            $refusal = $admission->refusal($customerId, $websiteId);
            if ($refusal !== null) {
                return $refusal;
            }
        }

        return null;
    }
}
