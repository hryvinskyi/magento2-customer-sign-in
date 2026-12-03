<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Plugin\Customer;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistryInterface;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterface;

/**
 * Notes, for the rest of the request, whose password the platform has just verified
 *
 * A wrong password throws before this runs, so only a verified password is noted.
 */
class RecordPasswordCheck
{
    /**
     * @param PasswordCheckRegistryInterface $checks
     */
    public function __construct(private readonly PasswordCheckRegistryInterface $checks)
    {
    }

    /**
     * Note the customer whose password was verified
     *
     * @param AccountManagementInterface $subject The plugin's subject, which the note does not need
     * @param CustomerInterface $customer
     * @return CustomerInterface
     */
    public function afterAuthenticate(
        AccountManagementInterface $subject,
        CustomerInterface $customer
    ): CustomerInterface {
        $this->checks->record((int) $customer->getId());

        return $customer;
    }
}
