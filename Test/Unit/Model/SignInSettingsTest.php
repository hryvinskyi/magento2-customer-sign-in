<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\SettingNumber;
use Hryvinskyi\CustomerSignIn\Model\SignInSettings;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The customer groups that need a second step, read from the stored list; and the time limit of a second step, which
 * never outlasts the day the daily purge keeps a pending sign-in and is read by the suite's one rule for number
 * settings
 */
class SignInSettingsTest extends TestCase
{
    /**
     * @param string $stored
     * @param list<int> $groups
     * @return void
     */
    #[DataProvider('storedGroups')]
    public function testOnlyWholeNumbersOfZeroOrMoreAreReadAsGroups(string $stored, array $groups): void
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn($stored);

        self::assertSame($groups, (new SignInSettings($config, new SettingNumber()))->secondStepGroups(1));
    }

    /**
     * @return array<string, array{string, list<int>}>
     */
    public static function storedGroups(): array
    {
        return [
            'numbers are read with the spaces around them, anything else is dropped' => ['1, 2,x', [1, 2]],
            'zero is a group, a number below it is not' => ['0,-1', [0]],
        ];
    }

    /**
     * @param string $stored Minutes
     * @param int $seconds
     * @return void
     */
    #[DataProvider('storedTimeLimits')]
    public function testTheSecondStepTimeLimitIsAtMostADay(string $stored, int $seconds): void
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn($stored);

        self::assertSame($seconds, (new SignInSettings($config, new SettingNumber()))->pendingLifetimeSeconds(1));
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function storedTimeLimits(): array
    {
        return [
            'the first minute past a day is cut to a day' => ['1441', 86400],
            'a limit within a day is kept' => ['30', 1800],
            'no limit of at least a minute takes the default of ten minutes' => ['0', 600],
            'a limit not written with digits alone takes the default of ten minutes' => [' 30 ', 600],
        ];
    }
}
