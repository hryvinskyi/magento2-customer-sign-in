<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignIn\Model\Session\SignedInCustomerInterface;
use Hryvinskyi\CustomerSignIn\Model\Session\SignInStampInterface;
use Hryvinskyi\CustomerSignInApi\Api\RecentSignInInterface;

/**
 * Reads the session's sign-in stamp against the signed-in customer and the website's window
 *
 * Only the engine writes the stamp, and only for a sign-in that proved identity; it is cleared when the customer
 * signs out. A stamp of another customer, or none, is never recent. The window includes its last second.
 */
class RecentSignIn implements RecentSignInInterface
{
    /**
     * @param SignInStampInterface $stamp
     * @param SignedInCustomerInterface $customer
     * @param RecentSignInWindowInterface $settings
     * @param CurrentWebsiteInterface $website
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly SignInStampInterface $stamp,
        private readonly SignedInCustomerInterface $customer,
        private readonly RecentSignInWindowInterface $settings,
        private readonly CurrentWebsiteInterface $website,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isRecent(): bool
    {
        $customerId = $this->customer->getId();
        $recordedAt = $this->stamp->recordedAt();
        if ($customerId === null || $recordedAt === null || $this->stamp->customerId() !== $customerId) {
            return false;
        }
        $age = $this->clock->now()->getTimestamp() - $recordedAt->getTimestamp();

        return $age <= $this->settings->recentSignInWindowSeconds($this->website->getId());
    }
}
