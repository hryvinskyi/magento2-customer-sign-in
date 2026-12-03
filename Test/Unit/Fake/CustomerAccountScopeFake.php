<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\CustomerAccountScopeInterface;

/**
 * Account sharing and the website of every customer's account, as the test sets them
 */
class CustomerAccountScopeFake implements CustomerAccountScopeInterface
{
    /**
     * @param bool $perWebsite
     * @param int $websiteId The website every customer's account belongs to
     */
    public function __construct(public bool $perWebsite = true, public int $websiteId = 1)
    {
    }

    /**
     * @inheritDoc
     */
    public function isPerWebsite(): bool
    {
        return $this->perWebsite;
    }

    /**
     * @inheritDoc
     */
    public function getWebsiteId(int $customerId): int
    {
        return $this->websiteId;
    }
}
