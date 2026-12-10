<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\VerificationClaimInterface;

/**
 * Asks every verification claim a store contributes, in order; the first refusal is the answer, and the claims after
 * it are not asked
 */
class VerificationClaims implements VerificationClaimInterface
{
    /**
     * @param array $claims
     * @phpstan-param array<string, VerificationClaimInterface> $claims
     */
    public function __construct(
        private readonly array $claims = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function claim(int $customerId, int $websiteId): ?RefusalReason
    {
        foreach ($this->claims as $claim) {
            $refusal = $claim->claim($customerId, $websiteId);
            if ($refusal !== null) {
                return $refusal;
            }
        }

        return null;
    }
}
