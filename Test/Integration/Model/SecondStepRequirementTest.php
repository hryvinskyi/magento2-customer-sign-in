<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Model;

use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\TestMethods;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepRequirementInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The second-step requirement as the application wires it, read from the settings saved for a website
 */
#[DbIsolation(true)]
class SecondStepRequirementTest extends TestCase
{
    /**
     * The id of the General customer group the platform installs
     */
    private const GENERAL = 1;

    /**
     * @var TestMethods
     */
    private TestMethods $methods;

    protected function setUp(): void
    {
        $this->methods = TestMethods::install();
    }

    protected function tearDown(): void
    {
        $this->methods->restore();
    }

    #[
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(CustomerFixture::class, ['group_id' => self::GENERAL], 'customer')
    ]
    public function testACustomerOfAGroupChosenForTheWebsiteOwesASecondStep(): void
    {
        $website = (int) Objects::get(StoreManagerInterface::class)->getWebsite('base')->getId();

        self::assertTrue(
            Objects::get(SecondStepRequirementInterface::class)->isOwedBy(Objects::fixtureId('customer'), $website)
        );
    }
}
