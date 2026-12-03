<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Observer;

use Hryvinskyi\CustomerSignIn\Model\Session\SignInStampInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Forgets the proven sign-in when the customer signs out
 *
 * Signing out keeps the session's other data, so without this a session opened again in the same browser without
 * any proof (an administrator signing in as the customer) would find the old stamp and pass as recent.
 */
class ForgetSignInStamp implements ObserverInterface
{
    /**
     * @param SignInStampInterface $stamp
     */
    public function __construct(private readonly SignInStampInterface $stamp)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $this->stamp->clear();
    }
}
