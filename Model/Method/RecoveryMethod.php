<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Method;

use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;

/**
 * The recovery codes: single-use backup answers to a second step that is due
 *
 * They never make a second step due and cannot sign in alone. They are on wherever a customer has them, because
 * they come and go with the customer's second-step factors.
 */
class RecoveryMethod implements SignInMethodInterface
{
    public const CODE = 'recovery';

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('Recovery codes');
    }

    /**
     * @inheritDoc
     */
    public function getRoles(): array
    {
        return [SignInRole::Recovery];
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $websiteId): bool
    {
        return true;
    }
}
