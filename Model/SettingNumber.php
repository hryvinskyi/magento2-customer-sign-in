<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface;

/**
 * Reads a stored number setting as digits alone
 */
class SettingNumber implements SettingNumberInterface
{
    /**
     * @inheritDoc
     */
    public function wholeNumber(mixed $stored, int $least): ?int
    {
        $text = is_int($stored) || is_string($stored) ? (string)$stored : '';
        $number = ctype_digit($text) ? filter_var($text, FILTER_VALIDATE_INT) : false;

        return is_int($number) && $number >= $least ? $number : null;
    }
}
