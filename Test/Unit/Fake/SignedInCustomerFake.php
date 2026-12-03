<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\Session\SignedInCustomerInterface;

/**
 * The customer the test says is signed in, or nobody
 */
class SignedInCustomerFake implements SignedInCustomerInterface
{
    /**
     * @param int|null $customerId
     */
    public function __construct(public ?int $customerId = null)
    {
    }

    /**
     * @inheritDoc
     */
    public function getId(): ?int
    {
        return $this->customerId;
    }
}
