<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Where customer accounts are valid: on every website of the installation, or only on the website each one belongs to
 */
interface CustomerAccountScopeInterface
{
    /**
     * Whether each customer account is kept on one website, rather than shared by every website
     *
     * @return bool
     */
    public function isPerWebsite(): bool;

    /**
     * Get the website the customer's account belongs to
     *
     * @param int $customerId
     * @return int
     * @throws NoSuchEntityException When no customer has the id
     */
    public function getWebsiteId(int $customerId): int;
}
