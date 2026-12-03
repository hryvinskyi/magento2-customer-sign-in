<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;

/**
 * Creates the outcome of each kind of sign-in step
 */
interface SignInOutcomeFactoryInterface
{
    /**
     * The customer's session is open
     *
     * @return SignInOutcomeInterface
     */
    public function signedIn(): SignInOutcomeInterface;

    /**
     * A pending sign-in waits for the second step
     *
     * @param int $attemptsLeft
     * @return SignInOutcomeInterface
     */
    public function verificationRequired(int $attemptsLeft): SignInOutcomeInterface;

    /**
     * The step was refused
     *
     * @param RefusalReason $reason
     * @param int|null $attemptsLeft Null when no pending sign-in goes on
     * @return SignInOutcomeInterface
     */
    public function refused(RefusalReason $reason, ?int $attemptsLeft): SignInOutcomeInterface;
}
