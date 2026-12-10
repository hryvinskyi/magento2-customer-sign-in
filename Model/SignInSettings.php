<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface;
use Hryvinskyi\CustomerSignIn\Model\Config\Source\SecondStepCoverage;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the settings of the `customer_sign_in/general` group
 *
 * A number is read by the suite's one rule for number settings: a value that is not written with digits alone or is
 * below 1, a missing one included, takes its shipped default, so a mistyped value never turns a limit off. The time
 * limit of a second step is at most a day: the daily purge deletes every pending sign-in started more than a day ago,
 * so a longer limit would end a pending sign-in that is still live.
 */
class SignInSettings implements
    PendingSignInLimitsInterface,
    VerifyFailureLimitInterface,
    RecentSignInWindowInterface,
    SecondStepRequirementSettingsInterface,
    FactorChangeNotificationSettingsInterface
{
    private const PENDING_LIFETIME = 'customer_sign_in/general/pending_lifetime';
    private const PENDING_ATTEMPTS = 'customer_sign_in/general/pending_attempts';
    private const VERIFY_FAILURES_PER_HOUR = 'customer_sign_in/general/verify_failures_per_hour';
    private const RECENT_SIGN_IN_WINDOW = 'customer_sign_in/general/recent_sign_in_window';
    private const REQUIRE_SECOND_STEP = 'customer_sign_in/general/require_second_step';
    private const REQUIRE_SECOND_STEP_GROUPS = 'customer_sign_in/general/require_second_step_groups';
    private const REQUIRE_SECOND_STEP_COVERAGE = 'customer_sign_in/general/require_second_step_coverage';
    private const NOTIFY = 'customer_sign_in/general/notify';
    private const SENDER_IDENTITY = 'customer_sign_in/general/sender_identity';
    private const TEMPLATE = 'customer_sign_in/general/template_%s';

    private const DEFAULT_PENDING_LIFETIME_MINUTES = 10;
    private const MAX_PENDING_LIFETIME_MINUTES = 1440;
    private const DEFAULT_PENDING_ATTEMPTS = 5;
    private const DEFAULT_VERIFY_FAILURES_PER_HOUR = 10;
    private const DEFAULT_RECENT_SIGN_IN_WINDOW_MINUTES = 15;

    /**
     * @param ScopeConfigInterface $config
     * @param SettingNumberInterface $numbers
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly SettingNumberInterface $numbers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function pendingLifetimeSeconds(int $websiteId): int
    {
        return 60 * min(
            $this->positive(self::PENDING_LIFETIME, $websiteId, self::DEFAULT_PENDING_LIFETIME_MINUTES),
            self::MAX_PENDING_LIFETIME_MINUTES
        );
    }

    /**
     * @inheritDoc
     */
    public function pendingAttempts(int $websiteId): int
    {
        return $this->positive(self::PENDING_ATTEMPTS, $websiteId, self::DEFAULT_PENDING_ATTEMPTS);
    }

    /**
     * @inheritDoc
     */
    public function verifyFailuresPerHour(int $websiteId): int
    {
        return $this->positive(self::VERIFY_FAILURES_PER_HOUR, $websiteId, self::DEFAULT_VERIFY_FAILURES_PER_HOUR);
    }

    /**
     * @inheritDoc
     */
    public function recentSignInWindowSeconds(int $websiteId): int
    {
        return 60 * $this->positive(
            self::RECENT_SIGN_IN_WINDOW,
            $websiteId,
            self::DEFAULT_RECENT_SIGN_IN_WINDOW_MINUTES
        );
    }

    /**
     * @inheritDoc
     */
    public function secondStepRequired(int $websiteId): bool
    {
        return $this->config->isSetFlag(self::REQUIRE_SECOND_STEP, ScopeInterface::SCOPE_WEBSITE, $websiteId);
    }

    /**
     * @inheritDoc
     */
    public function coversAllGroups(int $websiteId): bool
    {
        return $this->config->getValue(self::REQUIRE_SECOND_STEP_COVERAGE, ScopeInterface::SCOPE_WEBSITE, $websiteId)
            === SecondStepCoverage::ALL;
    }

    /**
     * @inheritDoc
     */
    public function secondStepGroups(int $websiteId): array
    {
        $value = $this->config->getValue(self::REQUIRE_SECOND_STEP_GROUPS, ScopeInterface::SCOPE_WEBSITE, $websiteId);
        if (!is_scalar($value)) {
            return [];
        }

        $groups = [];
        foreach (explode(',', (string) $value) as $entry) {
            $group = filter_var($entry, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if (is_int($group)) {
                $groups[] = $group;
            }
        }

        return $groups;
    }

    /**
     * @inheritDoc
     */
    public function notificationsEnabled(int $storeId): bool
    {
        return $this->config->isSetFlag(self::NOTIFY, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function senderIdentity(int $storeId): string
    {
        return $this->storeText(self::SENDER_IDENTITY, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function notificationTemplate(string $notification, int $storeId): string
    {
        return $this->storeText(sprintf(self::TEMPLATE, $notification), $storeId);
    }

    /**
     * A whole number of at least one, set for a website
     *
     * @param string $path
     * @param int $websiteId
     * @param int $default What a value that is no such number gives
     * @return int
     */
    private function positive(string $path, int $websiteId, int $default): int
    {
        return $this->numbers->wholeNumber(
            $this->config->getValue($path, ScopeInterface::SCOPE_WEBSITE, $websiteId),
            1
        ) ?? $default;
    }

    /**
     * A text set for a store view
     *
     * @param string $path
     * @param int $storeId
     * @return string
     */
    private function storeText(string $path, int $storeId): string
    {
        $value = $this->config->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_scalar($value) ? (string) $value : '';
    }
}
