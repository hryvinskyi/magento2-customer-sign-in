<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Observer;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Counts a registration as a check of the customer's password in this request
 *
 * The person who registers sets the password in the same request, so a session the registration opens proves who
 * they are as a password sign-in does: it is stamped as a recent sign-in, and the new customer adds their first
 * sign-in method without signing in again. A new account has no factor, so nothing is parked. A registration that
 * opens no session (an account that must be confirmed first) stamps nothing.
 */
class CountRegistrationAsPasswordCheck implements ObserverInterface
{
    /**
     * @param PasswordCheckRegistryInterface $checks
     */
    public function __construct(private readonly PasswordCheckRegistryInterface $checks)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $customer = $observer->getEvent()->getData('customer');
        if ($customer instanceof CustomerInterface && $customer->getId() !== null) {
            $this->checks->record((int) $customer->getId());
        }
    }
}
