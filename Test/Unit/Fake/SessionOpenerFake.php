<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\Session\SessionOpenerInterface;

/**
 * Records the customers whose session was opened
 */
class SessionOpenerFake implements SessionOpenerInterface
{
    /**
     * @var list<int>
     */
    public array $opened = [];

    /**
     * @inheritDoc
     */
    public function open(int $customerId): void
    {
        $this->opened[] = $customerId;
    }
}
