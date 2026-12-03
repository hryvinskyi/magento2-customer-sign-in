<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Recovery;

/**
 * Draws new recovery codes
 */
interface RecoveryCodeGeneratorInterface
{
    /**
     * Draw one code
     *
     * @return string RecoveryCodeFormat::LENGTH characters of RecoveryCodeFormat::ALPHABET, without separator
     */
    public function generate(): string;
}
