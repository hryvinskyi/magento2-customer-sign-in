<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Plugin\Customer;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordSignInGuardInterface;
use Hryvinskyi\CustomerSignIn\Model\Session\LoginTracesInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\Session;

/**
 * Changes what signing a customer into the storefront session means right after a password check
 *
 * For a customer whose password was verified in the same request and whose sign-ins need a second step, the call
 * parks the sign-in as a pending sign-in instead of opening a session: nobody is signed in and the customer login
 * event is not dispatched. What the password check's own announcement of the login already wrote into the session
 * is erased, so the guest session carries none of the customer's data. For everyone else the session opens as
 * before; when it opens right after the customer's password was verified, it is stamped as a sign-in that proved
 * identity. A registration counts as such a check, since the person set the password in the same request: the session
 * it opens is stamped too, and a new account has no factor, so nothing is parked. A session opened without a password
 * check in the request (an administrator signed in as the customer, a switch of store view) is opened unchanged and
 * never stamped.
 */
class ParkPasswordSignIn
{
    /**
     * @param PasswordSignInGuardInterface $guard
     * @param LoginTracesInterface $traces
     */
    public function __construct(
        private readonly PasswordSignInGuardInterface $guard,
        private readonly LoginTracesInterface $traces
    ) {
    }

    /**
     * Park or open a session given the customer's data
     *
     * @param Session $subject
     * @param callable $proceed
     * @param CustomerInterface $customer
     * @return Session
     */
    public function aroundSetCustomerDataAsLoggedIn(
        Session $subject,
        callable $proceed,
        CustomerInterface $customer
    ): Session {
        return $this->signIn($subject, $proceed, $customer, (int) $customer->getId());
    }

    /**
     * Park or open a session given the customer model
     *
     * @param Session $subject
     * @param callable $proceed
     * @param Customer $customer
     * @return Session
     */
    public function aroundSetCustomerAsLoggedIn(Session $subject, callable $proceed, Customer $customer): Session
    {
        $id = $customer->getId();

        return $this->signIn($subject, $proceed, $customer, is_numeric($id) ? (int) $id : 0);
    }

    /**
     * Park the sign-in when the second step is due, otherwise open the session and note it
     *
     * @param Session $subject
     * @param callable $proceed
     * @param CustomerInterface|Customer $customer
     * @param int $customerId
     * @return Session
     */
    private function signIn(
        Session $subject,
        callable $proceed,
        CustomerInterface|Customer $customer,
        int $customerId
    ): Session {
        if ($this->guard->isSecondStepDue($customerId)) {
            $this->guard->park($customerId);
            $this->traces->erase($customerId);

            return $subject;
        }
        $result = $proceed($customer);
        $this->guard->opened($customerId);

        return $result instanceof Session ? $result : $subject;
    }
}
