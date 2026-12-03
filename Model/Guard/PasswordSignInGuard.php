<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Guard;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignIn\Model\CurrentWebsiteInterface;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInStoreInterface;
use Hryvinskyi\CustomerSignIn\Model\Session\SignInStampInterface;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;

/**
 * Parks a password sign-in that needs a second step, and stamps one that does not as a proven sign-in
 */
class PasswordSignInGuard implements PasswordSignInGuardInterface
{
    /**
     * The method code a pending sign-in started by a password carries
     */
    public const PASSWORD_METHOD = 'password';

    /**
     * @param PasswordCheckRegistryInterface $checks
     * @param CustomerFactorsInterface $factors
     * @param PendingSignInStoreInterface $pendings
     * @param CurrentWebsiteInterface $website
     * @param SignInStampInterface $stamp
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly PasswordCheckRegistryInterface $checks,
        private readonly CustomerFactorsInterface $factors,
        private readonly PendingSignInStoreInterface $pendings,
        private readonly CurrentWebsiteInterface $website,
        private readonly SignInStampInterface $stamp,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isSecondStepDue(int $customerId): bool
    {
        return $this->checks->wasChecked($customerId) && $this->factors->requiresVerification($customerId);
    }

    /**
     * @inheritDoc
     */
    public function park(int $customerId): void
    {
        $this->pendings->start($customerId, $this->website->getId(), self::PASSWORD_METHOD);
        $this->checks->markParked();
    }

    /**
     * @inheritDoc
     */
    public function opened(int $customerId): void
    {
        if ($this->checks->wasChecked($customerId)) {
            $this->stamp->record($customerId, $this->clock->now());
        }
    }
}
