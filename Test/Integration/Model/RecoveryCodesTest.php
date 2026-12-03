<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Model;

use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\EnforcingTestMethod;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\SentMails;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\TestMethods;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RecoveryCodesInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A recovery code as shown to the customer, used through the service the container builds against the stored keyed
 * hashes: it works once, and its use is e-mailed
 */
#[DbIsolation(true)]
class RecoveryCodesTest extends TestCase
{
    /**
     * @var TestMethods
     */
    private TestMethods $methods;
    /**
     * @var SentMails
     */
    private SentMails $mails;

    protected function setUp(): void
    {
        $this->methods = TestMethods::install();
        $this->mails = SentMails::capture();
    }

    protected function tearDown(): void
    {
        $this->mails->stop();
        $this->methods->restore();
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACodeWorksOnceAndItsUseIsEmailed(): void
    {
        $customerId = Objects::fixtureId('customer');
        $enrolment = Objects::get(FactorEnrolmentInterface::class);
        $codes = $enrolment->enrol(
            $customerId,
            EnforcingTestMethod::CODE,
            'My phone',
            new class implements FactorDataWriterInterface {
                public function write(FactorInterface $factor): void
                {
                }
            }
        )->getRecoveryCodes();
        self::assertNotNull($codes);
        $recovery = Objects::get(RecoveryCodesInterface::class);
        $this->mails->forget();

        $first = $recovery->consume($customerId, $codes[0]);
        $second = $recovery->consume($customerId, $codes[0]);

        self::assertSame([true, false], [$first, $second]);
        self::assertSame(9, $recovery->remaining($customerId));
        self::assertCount(1, $this->mails->messages);
        self::assertSame([Objects::fixtureEmail('customer')], SentMails::recipients($this->mails->messages[0]));
    }
}
