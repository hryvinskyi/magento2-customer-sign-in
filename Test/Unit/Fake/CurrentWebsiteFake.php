<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\CurrentWebsiteInterface;

/**
 * The website the test says the request runs on
 */
class CurrentWebsiteFake implements CurrentWebsiteInterface
{
    /**
     * @param int $websiteId
     */
    public function __construct(public int $websiteId = 1)
    {
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return $this->websiteId;
    }
}
