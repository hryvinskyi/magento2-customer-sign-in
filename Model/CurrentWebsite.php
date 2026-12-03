<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Magento\Store\Model\StoreManagerInterface;

/**
 * The website of the store view the request runs in
 */
class CurrentWebsite implements CurrentWebsiteInterface
{
    /**
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return (int) $this->storeManager->getStore()->getWebsiteId();
    }
}
