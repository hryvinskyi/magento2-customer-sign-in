<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Config\Backend;

use Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * Saves a number setting only as a number the suite's rule takes at the field's least value
 *
 * The admin's save and `bin/magento config:set` run this model; a value written into `app/etc/env.php` or
 * `app/etc/config.php` by hand, or stored by code, does not pass through it, and its reader then takes the default it
 * ships. A field is given a configuration of this model in `etc/di.xml`: its least value, and the sentence that says
 * what the least value does when it does more than bound the number.
 */
class SettingNumberValue extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param SettingNumberInterface $numbers
     * @param int $least The field's least value
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     * @param string $leastMeaning What the least value does, told after a refusal; empty when it only bounds the number
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly SettingNumberInterface $numbers,
        private readonly int $least,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = [],
        private readonly string $leastMeaning = ''
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Refuse a value that is no whole number of the least value or more written with digits alone
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $value = $this->getValue();
        if ($this->numbers->wholeNumber($value, $this->least) !== null) {
            return parent::beforeSave();
        }

        $refusal = __('"%1" is not a whole number of %2 or more written with digits alone.', $value, $this->least);
        if ($this->leastMeaning === '') {
            throw new ValidatorException($refusal);
        }

        throw new ValidatorException(__('%1 %2', $refusal, $this->leastMeaning));
    }
}
