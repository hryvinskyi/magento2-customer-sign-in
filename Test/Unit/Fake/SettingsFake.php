<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\FactorChangeNotificationSettingsInterface;
use Hryvinskyi\CustomerSignIn\Model\RecentSignInWindowInterface;
use Hryvinskyi\CustomerSignIn\Model\SecondStepRequirementSettingsInterface;
use Hryvinskyi\CustomerSignIn\Model\VerifyFailureLimitInterface;

/**
 * The shipped defaults, the same for every website and store, and a second-step requirement set per website
 */
class SettingsFake implements
    VerifyFailureLimitInterface,
    RecentSignInWindowInterface,
    SecondStepRequirementSettingsInterface,
    FactorChangeNotificationSettingsInterface
{
    /**
     * Whether a second step is required, by website id; a website not listed requires none
     *
     * @var array<int, bool>
     */
    public array $secondStepRequired = [];

    /**
     * The customer groups that need a second step, by website id; a website not listed chose none
     *
     * @var array<int, list<int>>
     */
    public array $secondStepGroups = [];

    /**
     * @var int
     */
    public int $verifyFailuresPerHour = 10;

    /**
     * @inheritDoc
     */
    public function secondStepRequired(int $websiteId): bool
    {
        return $this->secondStepRequired[$websiteId] ?? false;
    }

    /**
     * @inheritDoc
     */
    public function secondStepGroups(int $websiteId): array
    {
        return $this->secondStepGroups[$websiteId] ?? [];
    }

    /**
     * Websites whose requirement covers every customer group
     *
     * @var list<int>
     */
    public array $coversAllGroups = [];

    /**
     * @inheritDoc
     */
    public function coversAllGroups(int $websiteId): bool
    {
        return in_array($websiteId, $this->coversAllGroups, true);
    }

    /**
     * @var int
     */
    public int $recentSignInWindowSeconds = 900;

    /**
     * @inheritDoc
     */
    public function recentSignInWindowSeconds(int $websiteId): int
    {
        return $this->recentSignInWindowSeconds;
    }

    /**
     * @inheritDoc
     */
    public function verifyFailuresPerHour(int $websiteId): int
    {
        return $this->verifyFailuresPerHour;
    }

    /**
     * @inheritDoc
     */
    public function notificationsEnabled(int $storeId): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function senderIdentity(int $storeId): string
    {
        return 'general';
    }

    /**
     * @inheritDoc
     */
    public function notificationTemplate(string $notification, int $storeId): string
    {
        return $notification;
    }
}
