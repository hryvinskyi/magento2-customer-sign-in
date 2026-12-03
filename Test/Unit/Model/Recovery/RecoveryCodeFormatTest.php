<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model\Recovery;

use Hryvinskyi\CustomerSignIn\Model\Recovery\RecoveryCodeFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A recovery code typed in any letter case, with any separator, is the code shown to the customer
 */
class RecoveryCodeFormatTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function typings(): array
    {
        return [
            'lower case, hyphen' => ['abcde-fghjk'],
            'space for the hyphen' => ['ABCDE FGHJK'],
        ];
    }

    #[DataProvider('typings')]
    public function testATypedCodeIsTheShownCode(string $typed): void
    {
        $format = new RecoveryCodeFormat();

        self::assertSame($format->normalise('ABCDE-FGHJK'), $format->normalise($typed));
        self::assertSame('ABCDE-FGHJK', $format->present($format->normalise($typed)));
    }
}
