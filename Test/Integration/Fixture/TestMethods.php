<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Fixture;

use Hryvinskyi\CustomerSignIn\Model\CustomerFactors;
use Hryvinskyi\CustomerSignIn\Model\EnrolmentValidator;
use Hryvinskyi\CustomerSignIn\Model\FactorEnrolment;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordSignInGuard;
use Hryvinskyi\CustomerSignIn\Model\Method\RecoveryMethod;
use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Model\Notification\EmailFactorChangeNotifier;
use Hryvinskyi\CustomerSignIn\Model\Notification\FactorChangeListeners;
use Hryvinskyi\CustomerSignIn\Model\RecoveryCodes;
use Hryvinskyi\CustomerSignIn\Model\SecondStepFactors;
use Hryvinskyi\CustomerSignIn\Model\SecondStepRequirement;
use Hryvinskyi\CustomerSignIn\Model\SignInFlow;
use Hryvinskyi\CustomerSignIn\Model\VerificationGate;
use Hryvinskyi\CustomerSignIn\Plugin\Customer\ParkPasswordSignIn;
use Hryvinskyi\CustomerSignIn\Plugin\Integration\RefuseTokenWithoutSecondStep;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Framework\Interception\PluginListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;

/**
 * Gives the test application's method pool the recovery codes and the enforcing test method
 *
 * The pool, and every service of the module that holds it, is shared by the whole process: they are dropped when the
 * test pool goes in and again by restore(), so the next test builds them from the application's own wiring. The
 * application's list of plugins keeps every plugin it has run, apart from the shared instances, so its plugins are
 * dropped too: a plugin built before the test pool went in would go on asking the pool it was built with.
 */
class TestMethods
{
    /**
     * Services that hold the method pool, directly or through another of them
     */
    private const HOLDERS = [
        MethodPool::class,
        CustomerFactors::class,
        SecondStepFactors::class,
        EnrolmentValidator::class,
        FactorEnrolment::class,
        RecoveryCodes::class,
        EmailFactorChangeNotifier::class,
        FactorChangeListeners::class,
        SignInFlow::class,
        VerificationGate::class,
        PasswordSignInGuard::class,
        ParkPasswordSignIn::class,
        RefuseTokenWithoutSecondStep::class,
        SecondStepRequirement::class,
    ];

    /**
     * Put the test pool in
     *
     * @return self
     */
    public static function install(): self
    {
        $objects = self::objects();
        self::forget($objects);
        $pool = $objects->create(MethodPool::class, [
            'methods' => [
                'recovery' => $objects->get(RecoveryMethod::class),
                EnforcingTestMethod::CODE => $objects->get(EnforcingTestMethod::class),
            ],
        ]);
        $objects->addSharedInstance($pool, MethodPool::class);

        return new self();
    }

    /**
     * Take the test pool out
     *
     * @return void
     */
    public function restore(): void
    {
        self::forget(self::objects());
    }

    /**
     * @param ObjectManager $objects
     * @return void
     */
    private static function forget(ObjectManager $objects): void
    {
        foreach (self::HOLDERS as $holder) {
            $objects->removeSharedInstance($holder);
        }
        $plugins = $objects->get(PluginListInterface::class);
        if ($plugins instanceof PluginList) {
            (new \ReflectionProperty(PluginList::class, '_pluginInstances'))->setValue($plugins, []);
        }
    }

    /**
     * @return ObjectManager
     */
    private static function objects(): ObjectManager
    {
        $objects = Bootstrap::getObjectManager();
        if (!$objects instanceof ObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }

        return $objects;
    }
}
