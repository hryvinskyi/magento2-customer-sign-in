<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Model\Config;

use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Magento\Config\Console\Command\ConfigSetCommand;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Console\Cli;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `bin/magento config:set` refuses a number setting of the suite below its least value, and the setting keeps the
 * value it had
 */
#[DbIsolation(true)]
class NumberSettingSaveTest extends TestCase
{
    private const ATTEMPTS = 'customer_sign_in/general/pending_attempts';

    protected function tearDown(): void
    {
        // The command cleans the configuration cache, which outlives the database transaction.
        Objects::get(ReinitableConfigInterface::class)->reinit();
    }

    public function testConfigSetRefusesANumberSettingBelowItsLeastValue(): void
    {
        $command = new CommandTester(Objects::get(ConfigSetCommand::class));
        $command->execute(['path' => self::ATTEMPTS, 'value' => '3']);

        $status = $command->execute(['path' => self::ATTEMPTS, 'value' => '0']);

        self::assertSame(Cli::RETURN_FAILURE, $status);
        self::assertStringContainsString('"0" is not a whole number of 1 or more', $command->getDisplay());
        self::assertSame('3', Objects::get(ScopeConfigInterface::class)->getValue(self::ATTEMPTS));
    }
}
