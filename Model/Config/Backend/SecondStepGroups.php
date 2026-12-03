<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Config\Backend;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;

/**
 * Saves the customer groups of the second-step requirement, and never an empty list below the default scope
 *
 * While a website or a store view inherits the requirement, the configuration page shows the groups field disabled
 * and hidden, and still posts an empty value for it. Saved, that value would give the scope a group list of its own
 * that covers nobody, while the page shows the scope as inheriting. An empty list is never a choice there: the field
 * is required while the requirement is switched on, and a scope that wants nobody covered switches the requirement
 * off. So an empty list below the default scope is not saved, and the scope keeps the groups it inherits.
 */
class SecondStepGroups extends Value
{
    /**
     * Skip saving an empty group list for a website or a store view
     *
     * @return $this
     */
    public function beforeSave()
    {
        if ($this->getScope() !== ScopeConfigInterface::SCOPE_TYPE_DEFAULT && $this->isEmptyList($this->getValue())) {
            $this->_dataSaveAllowed = false;
        }

        return parent::beforeSave();
    }

    /**
     * Whether a posted value names no group
     *
     * @param mixed $value A comma-separated list, or the list the page posts
     * @return bool
     */
    private function isEmptyList(mixed $value): bool
    {
        $entries = is_array($value) ? $value : explode(',', is_scalar($value) ? (string) $value : '');

        $named = array_filter(
            $entries,
            static fn (mixed $entry): bool => is_scalar($entry) && trim((string) $entry) !== ''
        );

        return $named === [];
    }
}
