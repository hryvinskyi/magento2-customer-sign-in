<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Config\Share;

/**
 * Reads the installation's account sharing setting and the website stored on a customer's account
 */
class CustomerAccountScope implements CustomerAccountScopeInterface
{
    /**
     * @param Share $share
     * @param CustomerRepositoryInterface $customers
     */
    public function __construct(
        private readonly Share $share,
        private readonly CustomerRepositoryInterface $customers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isPerWebsite(): bool
    {
        return (bool) $this->share->isWebsiteScope();
    }

    /**
     * @inheritDoc
     */
    public function getWebsiteId(int $customerId): int
    {
        return (int) $this->customers->getById($customerId)->getWebsiteId();
    }
}
