<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;

/**
 * A sign-in method with the roles and the switch the test gives it
 */
class MethodFake implements SignInMethodInterface
{
    /**
     * @param string $code
     * @param list<SignInRole> $roles
     * @param bool $enabled
     */
    public function __construct(
        private readonly string $code,
        private readonly array $roles,
        private readonly bool $enabled = true
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return ucfirst($this->code);
    }

    /**
     * @inheritDoc
     */
    public function getRoles(): array
    {
        return $this->roles;
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return $this->enabled;
    }
}
