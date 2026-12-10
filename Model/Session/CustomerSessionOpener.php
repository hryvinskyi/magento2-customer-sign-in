<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Session;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInStoreInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;

/**
 * Opens the customer session the way the platform's own sign-in does
 *
 * The platform's sign-in regenerates the session id, so a session id known before the sign-in is worthless after
 * it. The session's pending sign-in, in whatever state, is closed and forgotten: a signed-in session has no sign-in
 * waiting and no ended one to explain. The sign-in is stamped as one that proved identity.
 */
class CustomerSessionOpener implements SessionOpenerInterface
{
    /**
     * @param Session $session
     * @param CustomerRepositoryInterface $customers
     * @param PendingSignInStoreInterface $pendings
     * @param SignInStampInterface $stamp
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly Session $session,
        private readonly CustomerRepositoryInterface $customers,
        private readonly PendingSignInStoreInterface $pendings,
        private readonly SignInStampInterface $stamp,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function open(int $customerId): void
    {
        $customer = $this->customers->getById($customerId);
        $this->pendings->discard();
        $this->session->setCustomerDataAsLoggedIn($customer);
        $this->stamp->record($customerId, $this->clock->now());
    }
}
