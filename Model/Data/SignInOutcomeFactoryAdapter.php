<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Data;

use Hryvinskyi\CustomerSignIn\Model\SignInOutcomeFactoryInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterfaceFactory;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;

/**
 * Creates each kind of outcome through the factory Magento generates for the outcome contract
 */
class SignInOutcomeFactoryAdapter implements SignInOutcomeFactoryInterface
{
    /**
     * @param SignInOutcomeInterfaceFactory $outcomes
     */
    public function __construct(private readonly SignInOutcomeInterfaceFactory $outcomes)
    {
    }

    /**
     * @inheritDoc
     */
    public function signedIn(): SignInOutcomeInterface
    {
        return $this->outcomes->create([
            'kind' => SignInOutcomeKind::SignedIn,
            'refusalReason' => null,
            'attemptsLeft' => null,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function verificationRequired(int $attemptsLeft): SignInOutcomeInterface
    {
        return $this->outcomes->create([
            'kind' => SignInOutcomeKind::VerificationRequired,
            'refusalReason' => null,
            'attemptsLeft' => $attemptsLeft,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function refused(RefusalReason $reason, ?int $attemptsLeft): SignInOutcomeInterface
    {
        return $this->outcomes->create([
            'kind' => SignInOutcomeKind::Refused,
            'refusalReason' => $reason,
            'attemptsLeft' => $attemptsLeft,
        ]);
    }
}
