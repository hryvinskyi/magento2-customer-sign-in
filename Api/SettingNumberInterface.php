<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Api;

/**
 * The one reading of a number setting of the customer sign-in suite
 *
 * A stored value is a number only when it is written with digits alone (a whole number, or a text of digits that is
 * a whole number the platform can hold, without a sign, spaces or leading zeros) and is not below the setting's least
 * value. Anything else, a missing value included, is no number: a reader then takes the default it ships, so a
 * mistyped value never turns a limit off. The suite's own number fields refuse such a value when it is saved in the
 * admin or through `bin/magento config:set`; a value written into `app/etc/env.php` or `app/etc/config.php` by hand,
 * or stored by code, is not checked on its way in, and its reader takes the default for it.
 *
 * @api
 */
interface SettingNumberInterface
{
    /**
     * The number a stored setting holds
     *
     * @param mixed $stored The value as the store's configuration holds it
     * @param int $least The setting's least value
     * @return int|null Null when the stored value is no number of at least `$least`
     */
    public function wholeNumber(mixed $stored, int $least): ?int;
}
