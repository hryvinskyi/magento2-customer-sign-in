<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Session;

/**
 * The customer signed in to the current storefront session
 */
interface SignedInCustomerInterface
{
    /**
     * Get the signed-in customer's id
     *
     * @return int|null Null when nobody is signed in
     */
    public function getId(): ?int;
}
