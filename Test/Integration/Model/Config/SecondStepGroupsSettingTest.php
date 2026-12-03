<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Model\Config;

use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Magento\Config\Model\Config;
use Magento\Config\Model\ConfigFactory;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The customer groups of the second-step requirement, as the Sign-in Methods page saves them
 *
 * A website that inherits the requirement shows the groups field disabled and hidden, and the page still posts an
 * empty value for it. Saving that empty value at the website would give the website a group list of its own that
 * covers nobody, while the page shows it as inherited.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class SecondStepGroupsSettingTest extends TestCase
{
    private const GROUPS = 'customer_sign_in/general/require_second_step_groups';

    public function testAnEmptyGroupListSavedForAWebsiteLeavesTheWebsiteOnTheDefaultGroups(): void
    {
        $this->requireByDefaultFor('1,2');
        $website = (int) Objects::get(StoreManagerInterface::class)->getWebsite('base')->getId();
        $this->sectionPost($website, [
            'general' => ['fields' => ['require_second_step_groups' => ['value' => '']]],
        ])->save();
        Objects::get(ReinitableConfigInterface::class)->reinit();

        self::assertSame(
            '1,2',
            Objects::get(ScopeConfigInterface::class)->getValue(self::GROUPS, ScopeInterface::SCOPE_WEBSITE, $website)
        );
    }

    public function testGroupsChosenForAWebsiteAreTheWebsitesOwn(): void
    {
        $this->requireByDefaultFor('1,2');
        $website = (int) Objects::get(StoreManagerInterface::class)->getWebsite('base')->getId();
        $this->sectionPost($website, [
            'general' => ['fields' => ['require_second_step_groups' => ['value' => ['3']]]],
        ])->save();
        Objects::get(ReinitableConfigInterface::class)->reinit();

        self::assertSame(
            '3',
            Objects::get(ScopeConfigInterface::class)->getValue(self::GROUPS, ScopeInterface::SCOPE_WEBSITE, $website)
        );
    }

    /**
     * Store the requirement, switched on for the given groups, at the default scope
     *
     * @param string $groups
     * @return void
     */
    private function requireByDefaultFor(string $groups): void
    {
        $writer = Objects::get(WriterInterface::class);
        $writer->save('customer_sign_in/general/require_second_step', '1');
        $writer->save(self::GROUPS, $groups);
    }

    /**
     * The Sign-in Methods section as the configuration page posts it for a website
     *
     * @param int $website
     * @param array<string, mixed> $groups
     * @return Config
     */
    private function sectionPost(int $website, array $groups): Config
    {
        return Objects::get(ConfigFactory::class)->create(['data' => [
            'section' => 'customer_sign_in',
            'website' => $website,
            'store' => null,
            'groups' => $groups,
        ]]);
    }
}
