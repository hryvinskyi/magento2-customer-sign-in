<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\Session\LoginTracesInterface;

/**
 * Records the customers whose login traces were erased
 */
class LoginTracesFake implements LoginTracesInterface
{
    /**
     * @var list<int>
     */
    public array $erasedFor = [];

    /**
     * @inheritDoc
     */
    public function erase(int $customerId): void
    {
        $this->erasedFor[] = $customerId;
    }
}
