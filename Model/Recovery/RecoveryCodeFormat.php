<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Recovery;

/**
 * How a recovery code is written and read
 *
 * A code is ten characters of an alphabet without the characters people confuse (0 and O, 1, I and L), shown as two
 * groups of five joined by a hyphen. What a customer types is read case-insensitively, with every character outside
 * the alphabet dropped, so spaces, hyphens and other separators do not matter.
 */
class RecoveryCodeFormat
{
    public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    public const LENGTH = 10;

    private const GROUP = 5;

    /**
     * The code a customer typed, in the form it is hashed in
     *
     * @param string $typed
     * @return string
     */
    public function normalise(string $typed): string
    {
        return (string) preg_replace('/[^' . self::ALPHABET . ']/', '', strtoupper($typed));
    }

    /**
     * Whether a normalised code has the shape of a recovery code
     *
     * @param string $normalised
     * @return bool
     */
    public function isWellFormed(string $normalised): bool
    {
        return strlen($normalised) === self::LENGTH;
    }

    /**
     * A normalised code as the customer is shown it
     *
     * @param string $normalised
     * @return string
     */
    public function present(string $normalised): string
    {
        return substr($normalised, 0, self::GROUP) . '-' . substr($normalised, self::GROUP);
    }
}
