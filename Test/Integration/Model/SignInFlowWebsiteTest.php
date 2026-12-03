<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Model;

use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Model\SignInFlow;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Customer\Model\Config\Share;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Test\Fixture\Group as GroupFixture;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\Store\Test\Fixture\Website as WebsiteFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A first step finished on the default website for a customer whose account belongs to a second website, with
 * accounts kept per website as the installation reads that setting: nobody is signed in
 *
 * A website and its store view are created outside a transaction, so the test runs without database isolation and
 * every fixture removes what it made.
 */
#[DbIsolation(false), AppIsolation(true), AppArea('frontend')]
class SignInFlowWebsiteTest extends TestCase
{
    /**
     * The code of the sign-in method the test's pool holds
     */
    private const METHOD = 'test_sign_in';

    protected function tearDown(): void
    {
        Objects::get(Session::class)->logout();
    }

    #[
        Config(Share::XML_PATH_CUSTOMER_ACCOUNT_SHARE, Share::SHARE_WEBSITE),
        DataFixture(WebsiteFixture::class, as: 'second_website'),
        DataFixture(GroupFixture::class, ['website_id' => '$second_website.id$'], 'second_group'),
        DataFixture(StoreFixture::class, ['store_group_id' => '$second_group.id$'], 'second_store'),
        DataFixture(
            CustomerFixture::class,
            ['website_id' => '$second_website.id$', 'store_id' => '$second_store.id$'],
            'customer'
        )
    ]
    public function testAnAccountOfAnotherWebsiteIsNotSignedInWhileAccountsAreKeptPerWebsite(): void
    {
        $outcome = $this->flow()->completeFirstStep(Objects::fixtureId('customer'), self::METHOD);

        self::assertSame(
            [SignInOutcomeKind::Refused, RefusalReason::WrongWebsite],
            [$outcome->getKind(), $outcome->getRefusalReason()]
        );
        self::assertFalse(Objects::get(Session::class)->isLoggedIn());
    }

    /**
     * The flow the application wires, with a pool that holds one method able to sign in alone
     *
     * @return SignInFlowInterface
     */
    private function flow(): SignInFlowInterface
    {
        $objects = Bootstrap::getObjectManager();
        $pool = $objects->create(MethodPool::class, [
            'methods' => [
                self::METHOD => new class implements SignInMethodInterface {
                    public function getCode(): string
                    {
                        return 'test_sign_in';
                    }

                    public function getLabel(): string
                    {
                        return 'Test sign-in';
                    }

                    public function getRoles(): array
                    {
                        return [SignInRole::SignIn];
                    }

                    public function isEnabled(int $websiteId): bool
                    {
                        return true;
                    }
                },
            ],
        ]);
        $flow = $objects->create(SignInFlow::class, ['methods' => $pool]);
        if (!$flow instanceof SignInFlowInterface) {
            throw new \LogicException('The test application made no sign-in flow.');
        }

        return $flow;
    }
}
