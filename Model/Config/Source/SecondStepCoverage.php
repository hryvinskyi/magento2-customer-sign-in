<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Whom a website's second-step requirement covers: every customer group, or the groups an administrator chose
 */
class SecondStepCoverage implements OptionSourceInterface
{
    public const ALL = 'all';
    public const GROUPS = 'groups';

    /**
     * @inheritDoc
     *
     * @phpstan-return list<array{value: string, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::GROUPS, 'label' => __('Chosen Customer Groups')],
            ['value' => self::ALL, 'label' => __('All Customer Groups')],
        ];
    }
}
