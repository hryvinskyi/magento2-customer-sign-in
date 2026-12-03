<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\Data\SignInOutcome;
use Hryvinskyi\CustomerSignIn\Model\SignInOutcomeFactoryInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;

/**
 * Creates outcomes directly, where the application asks the generated factory
 */
class OutcomeFactoryFake implements SignInOutcomeFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function signedIn(): SignInOutcomeInterface
    {
        return new SignInOutcome(SignInOutcomeKind::SignedIn, null, null);
    }

    /**
     * @inheritDoc
     */
    public function verificationRequired(int $attemptsLeft): SignInOutcomeInterface
    {
        return new SignInOutcome(SignInOutcomeKind::VerificationRequired, null, $attemptsLeft);
    }

    /**
     * @inheritDoc
     */
    public function refused(RefusalReason $reason, ?int $attemptsLeft): SignInOutcomeInterface
    {
        return new SignInOutcome(SignInOutcomeKind::Refused, $reason, $attemptsLeft);
    }
}
