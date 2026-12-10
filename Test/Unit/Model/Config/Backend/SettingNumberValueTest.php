<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model\Config\Backend;

use Hryvinskyi\CustomerSignIn\Model\Config\Backend\SettingNumberValue;
use Hryvinskyi\CustomerSignIn\Model\SettingNumber;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A number setting is saved only as a number the suite's reader takes at the field's least value; any other value is
 * refused with a message that names the value and the least value, and the meaning of the least value when the field
 * gives one
 */
class SettingNumberValueTest extends TestCase
{
    /**
     * @param string $value
     * @param int $least
     * @param string $leastMeaning
     * @param string|null $refusal The message of the refusal, or null when the value is saved
     * @return void
     */
    #[DataProvider('values')]
    public function testOnlyANumberAtTheLeastValueOrMoreIsSaved(
        string $value,
        int $least,
        string $leastMeaning,
        ?string $refusal
    ): void {
        $context = $this->createStub(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createStub(ManagerInterface::class));
        $setting = new SettingNumberValue(
            $context,
            $this->createStub(Registry::class),
            $this->createStub(ScopeConfigInterface::class),
            $this->createStub(TypeListInterface::class),
            new SettingNumber(),
            $least,
            null,
            null,
            [],
            $leastMeaning
        );
        $setting->setValue($value);

        try {
            $setting->beforeSave();
            $message = null;
        } catch (ValidatorException $exception) {
            $message = $exception->getMessage();
        }

        self::assertSame($refusal, $message);
    }

    /**
     * @return array<string, array{string, int, string, string|null}>
     */
    public static function values(): array
    {
        return [
            'the least value is saved' => ['1', 1, '', null],
            'one below the least value is refused' => [
                '0',
                1,
                '',
                '"0" is not a whole number of 1 or more written with digits alone.',
            ],
            'a mistyped value is refused, with the meaning of the least value' => [
                '10x',
                0,
                '0 turns it off.',
                '"10x" is not a whole number of 0 or more written with digits alone. 0 turns it off.',
            ],
        ];
    }
}
