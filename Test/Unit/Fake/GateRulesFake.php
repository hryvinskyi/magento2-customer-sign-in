<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepFailedListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInPassedListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationAdmissionInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationClaimInterface;

/**
 * A store's own rules around the gate: refuses an admission or a claim when told to, and records what it was asked
 * and told
 */
class GateRulesFake implements
    VerificationAdmissionInterface,
    VerificationClaimInterface,
    SignInPassedListenerInterface,
    SecondStepFailedListenerInterface
{
    /**
     * @var RefusalReason|null What every admission answers
     */
    public ?RefusalReason $admission = null;

    /**
     * @var RefusalReason|null What every claim answers
     */
    public ?RefusalReason $claim = null;

    /**
     * @var int How many entries were claimed
     */
    public int $claims = 0;

    /**
     * @var list<array{int, int}> Customer and website of each step told as passed
     */
    public array $passed = [];

    /**
     * @var list<array{int, int}> Customer and website of each step told as failed
     */
    public array $failed = [];

    /**
     * @inheritDoc
     */
    public function refusal(int $customerId, int $websiteId): ?RefusalReason
    {
        return $this->admission;
    }

    /**
     * @inheritDoc
     */
    public function claim(int $customerId, int $websiteId): ?RefusalReason
    {
        $this->claims++;

        return $this->claim;
    }

    /**
     * @inheritDoc
     */
    public function passed(int $customerId, int $websiteId): void
    {
        $this->passed[] = [$customerId, $websiteId];
    }

    /**
     * @inheritDoc
     */
    public function failed(int $customerId, int $websiteId): void
    {
        $this->failed[] = [$customerId, $websiteId];
    }
}
