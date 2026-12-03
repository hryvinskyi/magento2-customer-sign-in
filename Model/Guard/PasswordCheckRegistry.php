<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Guard;

use Hryvinskyi\CustomerSignInApi\Api\ParkedSignInInterface;

/**
 * The request's record of verified customer passwords and parked sign-ins, held in memory
 *
 * One shared instance serves the whole request, and a PHP-FPM worker builds a new one for each request. An
 * application server that keeps objects between requests must call _resetState() after each one, so a password
 * verified in one request never counts in the next.
 */
class PasswordCheckRegistry implements PasswordCheckRegistryInterface, ParkedSignInInterface
{
    /**
     * @var array<int, true>
     */
    private array $checked = [];

    /**
     * @var bool
     */
    private bool $parked = false;

    /**
     * @inheritDoc
     */
    public function record(int $customerId): void
    {
        $this->checked[$customerId] = true;
    }

    /**
     * @inheritDoc
     */
    public function wasChecked(int $customerId): bool
    {
        return isset($this->checked[$customerId]);
    }

    /**
     * @inheritDoc
     */
    public function markParked(): void
    {
        $this->parked = true;
    }

    /**
     * @inheritDoc
     */
    public function isParkedInThisRequest(): bool
    {
        return $this->parked;
    }

    /**
     * Forget everything the request recorded
     *
     * @return void
     */
    public function _resetState(): void
    {
        $this->checked = [];
        $this->parked = false;
    }
}
