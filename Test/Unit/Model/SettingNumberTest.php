<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\SettingNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A stored number setting is a number only when it is written with digits alone and is not below the setting's least
 * value; anything else, a missing value included, is no number, so the reader takes its shipped default and a mistyped
 * value never turns a limit off
 */
class SettingNumberTest extends TestCase
{
    /**
     * @param mixed $stored
     * @param int $least
     * @param int|null $number
     * @return void
     */
    #[DataProvider('storedValues')]
    public function testOnlyDigitsAloneAtTheLeastValueOrMoreAreANumber(mixed $stored, int $least, ?int $number): void
    {
        self::assertSame($number, (new SettingNumber())->wholeNumber($stored, $least));
    }

    /**
     * @return array<string, array{mixed, int, int|null}>
     */
    public static function storedValues(): array
    {
        return [
            'digits are a number' => ['30', 1, 30],
            'a whole number stored as one is a number' => [5, 1, 5],
            'the least value, the last one taken, is a number' => ['1', 1, 1],
            'one below the least value, the first one refused, is none' => ['0', 1, null],
            'zero is a number where the least value is zero' => ['0', 0, 0],
            'a negative whole number is none' => [-1, 0, null],
            'digits with spaces around them are none' => [' 6 ', 0, null],
            'digits followed by letters are none' => ['10x', 0, null],
            'an empty value is none' => ['', 0, null],
            'a missing value is none' => [null, 0, null],
            'digits too many for a whole number are none' => ['99999999999999999999', 0, null],
        ];
    }
}
