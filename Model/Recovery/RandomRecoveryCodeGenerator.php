<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Recovery;

/**
 * Draws each character of a code from the operating system's cryptographically secure random source
 */
class RandomRecoveryCodeGenerator implements RecoveryCodeGeneratorInterface
{
    /**
     * @inheritDoc
     */
    public function generate(): string
    {
        $last = strlen(RecoveryCodeFormat::ALPHABET) - 1;
        $code = '';
        for ($i = 0; $i < RecoveryCodeFormat::LENGTH; $i++) {
            $code .= RecoveryCodeFormat::ALPHABET[random_int(0, $last)];
        }

        return $code;
    }
}
