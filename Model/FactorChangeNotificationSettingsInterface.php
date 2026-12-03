<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

/**
 * The e-mails that tell customers about changes of their sign-in methods, read for a store view
 */
interface FactorChangeNotificationSettingsInterface
{
    public const NOTIFICATION_FACTOR_ADDED = 'factor_added';
    public const NOTIFICATION_FACTOR_REMOVED = 'factor_removed';
    public const NOTIFICATION_RECOVERY_CODE_USED = 'recovery_code_used';

    /**
     * Whether customers are e-mailed about changes of their sign-in methods
     *
     * @param int $storeId
     * @return bool
     */
    public function notificationsEnabled(int $storeId): bool;

    /**
     * The sender identity of those e-mails
     *
     * @param int $storeId
     * @return string
     */
    public function senderIdentity(int $storeId): string;

    /**
     * The e-mail template of a notification
     *
     * @param string $notification One of the NOTIFICATION_* constants
     * @param int $storeId
     * @return string
     */
    public function notificationTemplate(string $notification, int $storeId): string;
}
