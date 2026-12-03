<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Session;

use Magento\Customer\Model\ResourceModel\Visitor as VisitorResource;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;
use Magento\Customer\Model\Visitor;
use Magento\Framework\Session\Storage as VisitorSessionStorage;

/**
 * Erases what the platform's customer login event writes on the storefront, in the customer session and the visitor
 *
 * The event's listeners copy the customer's tax class and default tax billing and shipping addresses into the
 * customer session, so that cached pages are told apart by the customer's tax; and they bind the request's visitor
 * to the customer: the visitor is marked as logging in, its stored row gets the customer's id, and the copy of the
 * visitor the session keeps follows. Those values are removed and the binding is undone. Nothing else the session
 * holds is touched, so the page to return to after signing in survives. A visitor the event did not bind in this
 * request, because it already belonged to a customer, is left as it is.
 */
class CustomerSessionLoginTraces implements LoginTracesInterface
{
    /**
     * The customer session keys the login event writes the customer's tax data under
     */
    private const TAX_KEYS = ['customer_tax_class_id', 'default_tax_billing_address', 'default_tax_shipping_address'];

    /**
     * The flag the login event sets on a visitor it binds to the customer
     */
    private const BOUND_NOW = 'do_customer_login';

    /**
     * The key the visitor's copy is kept under in its session
     */
    private const VISITOR_COPY = 'visitor_data';

    /**
     * @param Session $session Started here, which binds the storage below to the request's session
     * @param Storage $storage The customer session's data
     * @param Visitor $visitor The request's visitor, as the login event bound it
     * @param VisitorResource $visitors
     * @param VisitorSessionStorage $visitorSessionData The data of the session that keeps the visitor's copy, which
     *     the visitor reached and so started when the login event bound it
     */
    public function __construct(
        private readonly Session $session,
        private readonly Storage $storage,
        private readonly Visitor $visitor,
        private readonly VisitorResource $visitors,
        private readonly VisitorSessionStorage $visitorSessionData
    ) {
    }

    /**
     * @inheritDoc
     */
    public function erase(int $customerId): void
    {
        $this->session->start();
        foreach (self::TAX_KEYS as $key) {
            $this->storage->unsetData($key);
        }
        $this->unbindVisitor($customerId);
    }

    /**
     * Undo the visitor's binding to the customer, when the login event made it in this request
     *
     * @param int $customerId
     * @return void
     */
    private function unbindVisitor(int $customerId): void
    {
        $boundTo = $this->visitor->getData('customer_id');
        if ($this->visitor->getData(self::BOUND_NOW) !== true
            || !is_numeric($boundTo)
            || (int) $boundTo !== $customerId
        ) {
            return;
        }
        $this->visitor->unsetData(self::BOUND_NOW);
        $this->visitor->setData('customer_id', null);
        if ($this->visitor->getId() === null) {
            return;
        }
        $this->visitors->save($this->visitor);
        $this->visitorSessionData->setData(self::VISITOR_COPY, $this->visitor->getData());
    }
}
