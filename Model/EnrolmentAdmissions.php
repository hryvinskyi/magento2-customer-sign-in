<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\EnrolmentAdmissionInterface;
use Magento\Framework\Phrase;

/**
 * Asks every enrolment admission a store contributes, in order; the first refusal is the answer
 */
class EnrolmentAdmissions implements EnrolmentAdmissionInterface
{
    /**
     * @param array $admissions
     * @phpstan-param array<string, EnrolmentAdmissionInterface> $admissions
     */
    public function __construct(
        private readonly array $admissions = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function refusal(int $customerId): ?Phrase
    {
        foreach ($this->admissions as $admission) {
            $refusal = $admission->refusal($customerId);
            if ($refusal !== null) {
                return $refusal;
            }
        }

        return null;
    }
}
