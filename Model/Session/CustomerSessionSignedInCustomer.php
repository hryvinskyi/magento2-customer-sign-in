<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Session;

use Magento\Customer\Model\Session;

/**
 * The customer the platform's customer session says is signed in
 */
class CustomerSessionSignedInCustomer implements SignedInCustomerInterface
{
    /**
     * @param Session $session
     */
    public function __construct(private readonly Session $session)
    {
    }

    /**
     * @inheritDoc
     */
    public function getId(): ?int
    {
        $id = $this->session->getCustomerId();

        return $this->session->isLoggedIn() && is_numeric($id) ? (int) $id : null;
    }
}
