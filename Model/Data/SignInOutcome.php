<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Data;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;

/**
 * How a sign-in step ended
 *
 * Valid by construction: a refusal reason is given exactly when the kind is Refused, and entries left are never
 * negative.
 */
class SignInOutcome implements SignInOutcomeInterface
{
    /**
     * @param SignInOutcomeKind $kind
     * @param RefusalReason|null $refusalReason
     * @param int|null $attemptsLeft
     * @throws \InvalidArgumentException When the reason does not fit the kind, or the entries left are negative
     */
    public function __construct(
        private readonly SignInOutcomeKind $kind,
        private readonly ?RefusalReason $refusalReason = null,
        private readonly ?int $attemptsLeft = null
    ) {
        if (($kind === SignInOutcomeKind::Refused) !== ($refusalReason !== null)) {
            throw new \InvalidArgumentException('A sign-in outcome has a refusal reason exactly when it is refused.');
        }
        if ($attemptsLeft !== null && $attemptsLeft < 0) {
            throw new \InvalidArgumentException('A sign-in outcome cannot leave a negative number of entries.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getKind(): SignInOutcomeKind
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getRefusalReason(): ?RefusalReason
    {
        return $this->refusalReason;
    }

    /**
     * @inheritDoc
     */
    public function getAttemptsLeft(): ?int
    {
        return $this->attemptsLeft;
    }
}
