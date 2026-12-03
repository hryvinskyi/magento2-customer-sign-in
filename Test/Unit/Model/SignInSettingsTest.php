<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\SignInSettings;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The customer groups that need a second step, read from the stored list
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

        self::assertSame($groups, (new SignInSettings($config))->secondStepGroups(1));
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
}
