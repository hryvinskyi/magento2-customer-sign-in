<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Model;

use Hryvinskyi\CustomerSignIn\Model\EnrolmentValidator;
use Hryvinskyi\CustomerSignIn\Model\FactorEnrolment;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\EnforcingTestMethod;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\SentMails;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\TestMethods;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\EnrolmentAdmissionInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\FactorChangeListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDetailsProviderInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Phrase;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Enrolling and removing factors through the services the container builds, on the real tables: the recovery codes
 * come and go with the last second-step factor, the enrolment is one transaction, and the customer is e-mailed
 * about a removal
 *
 * While the website's second-step requirement covers a customer, the customer may not remove their last
 * second-step factor; with another one left they may, and an administrator or an erasure run removes it whatever
 * the requirement says.
 */
#[DbIsolation(true)]
class FactorEnrolmentTest extends TestCase
{
    /**
     * The id of the General customer group the platform installs
     */
    private const GENERAL = 1;

    private const LAST_SECOND_STEP_REFUSAL =
        'Your store requires a second sign-in step. Add another method before you remove this one.';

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
    public function testRemovingTheLastSecondStepFactorDeletesTheRecoveryCodesAndNoSecondStepIsDue(): void
    {
        $customerId = $this->customerId();
        $enrolled = $this->enrolment()->enrol($customerId, EnforcingTestMethod::CODE, 'My phone', $this->writer());
        $codes = $enrolled->getRecoveryCodes();
        $recoveryFactorId = $this->recoveryFactorId($customerId);

        self::assertNotNull($codes);
        self::assertCount(10, array_unique($codes));
        self::assertSame(10, $this->codeRows($recoveryFactorId));
        self::assertTrue($this->factors()->requiresVerification($customerId));

        $this->enrolment()->remove($customerId, $enrolled->getFactor()->getFactorId(), RemovalActor::Customer);

        self::assertSame([], $this->factors()->listFor($customerId));
        self::assertSame(0, $this->codeRows($recoveryFactorId));
        self::assertFalse($this->factors()->requiresVerification($customerId));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testRemovingAFactorEmailsTheCustomerNamingTheMethod(): void
    {
        $customerId = $this->customerId();
        $enrolled = $this->enrolment()->enrol($customerId, EnforcingTestMethod::CODE, 'My phone', $this->writer());
        $this->mails->forget();

        $this->enrolment()->remove($customerId, $enrolled->getFactor()->getFactorId(), RemovalActor::Customer);

        self::assertCount(1, $this->mails->messages);
        $message = $this->mails->messages[0];
        self::assertSame([Objects::fixtureEmail('customer')], SentMails::recipients($message));
        self::assertStringContainsString(EnforcingTestMethod::LABEL, SentMails::text($message));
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
    public function testAnErasureRemovesEveryFactorOfACustomerTheRequirementCoversAndEmailsNobody(): void
    {
        $customerId = $this->customerId();
        $this->enrolment()->enrol($customerId, EnforcingTestMethod::CODE, 'My phone', $this->writer());
        $this->mails->forget();

        $this->enrolment()->removeAll($customerId, RemovalActor::Erasure);

        self::assertSame([], $this->factors()->listFor($customerId));
        self::assertSame([], $this->mails->messages);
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
    public function testACustomerTheRequirementCoversCannotRemoveTheirLastSecondStepFactor(): void
    {
        $customerId = $this->customerId();
        $enrolled = $this->enrolment()->enrol($customerId, EnforcingTestMethod::CODE, 'My phone', $this->writer());
        $this->mails->forget();

        try {
            $this->enrolment()->remove($customerId, $enrolled->getFactor()->getFactorId(), RemovalActor::Customer);
            self::fail('The last second-step factor was removed.');
        } catch (SignInRefusedException $refusal) {
            self::assertSame(self::LAST_SECOND_STEP_REFUSAL, $refusal->getMessage());
        }

        self::assertSame(['My phone', 'recovery'], $this->labelsAndRecovery($customerId));
        self::assertSame([], $this->mails->messages, 'Nobody is told of a removal that did not happen');
    }

    /**
     * Each removal the requirement lets through for a customer it covers: by the customer while another second-step
     * factor is left, and by each other actor of the closed set even when the factor is the last one
     *
     * @return array<string, array{RemovalActor, list<string>, list<string>}>
     */
    public static function removalsTheRequirementAllows(): array
    {
        return [
            'the customer, with another second-step factor left' => [
                RemovalActor::Customer,
                ['My phone', 'My tablet'],
                ['My tablet', 'recovery'],
            ],
            'an administrator, the last one' => [RemovalActor::Admin, ['My phone'], []],
            'an erasure run, the last one' => [RemovalActor::Erasure, ['My phone'], []],
        ];
    }

    /**
     * @param RemovalActor $actor
     * @param list<string> $enrolled Labels of the second-step factors enrolled; the first is removed
     * @param list<string> $left Labels of the factors left after the removal, with recovery for the codes
     */
    #[
        DataProvider('removalsTheRequirementAllows'),
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(CustomerFixture::class, ['group_id' => self::GENERAL], 'customer')
    ]
    public function testTheRequirementLetsThisRemovalOfASecondStepFactorThrough(
        RemovalActor $actor,
        array $enrolled,
        array $left
    ): void {
        $customerId = $this->customerId();
        $factorIds = [];
        foreach ($enrolled as $label) {
            $factorIds[] = $this->enrolment()
                ->enrol($customerId, EnforcingTestMethod::CODE, $label, $this->writer())
                ->getFactor()
                ->getFactorId();
        }

        $this->enrolment()->remove($customerId, $factorIds[0], $actor);

        self::assertSame($left, $this->labelsAndRecovery($customerId));
    }

    /**
     * Runs outside the test's own transaction: inside it the enrolment's transaction would only be nested, and a
     * nested rollback undoes nothing until the outer one ends
     */
    #[DbIsolation(false), DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAWriterThatFailsLeavesNoFactorAndNoRecoveryCodes(): void
    {
        $customerId = $this->customerId();
        $failing = new class implements FactorDataWriterInterface {
            public function write(FactorInterface $factor): void
            {
                throw new \RuntimeException('The method could not store its data.');
            }
        };

        try {
            $this->enrolment()->enrol($customerId, EnforcingTestMethod::CODE, 'My phone', $failing);
            self::fail('The writer\'s failure was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('The method could not store its data.', $exception->getMessage());
        }

        self::assertSame([], $this->factors()->listFor($customerId));
        self::assertFalse($this->factors()->requiresVerification($customerId));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAnEnrolmentAdmissionsRefusalIsThrownAndNothingIsWritten(): void
    {
        $customerId = $this->customerId();
        $admission = new class implements EnrolmentAdmissionInterface {
            public function refusal(int $customerId): Phrase
            {
                return __('Confirm your e-mail address before you add a sign-in method.');
            }
        };
        $validator = Bootstrap::getObjectManager()->create(EnrolmentValidator::class, ['admissions' => $admission]);
        self::assertInstanceOf(EnrolmentValidator::class, $validator);
        $enrolment = $this->enrolmentWith(['validator' => $validator]);

        try {
            $enrolment->enrol($customerId, EnforcingTestMethod::CODE, 'My phone', $this->writer());
            self::fail('The refused enrolment went through.');
        } catch (SignInRefusedException $refusal) {
            self::assertSame('Confirm your e-mail address before you add a sign-in method.', $refusal->getMessage());
        }

        self::assertSame([], $this->factors()->listFor($customerId));
    }

    /**
     * One row for each way a factor is removed
     *
     * @return array<string, array{bool}>
     */
    public static function removalWays(): array
    {
        return [
            'one factor' => [false],
            'every factor' => [true],
        ];
    }

    /**
     * The details provider answers from the factor's stored row, so its answer shows whether it ran before the delete
     *
     * @param bool $all
     */
    #[DataProvider('removalWays'), DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheListenersGetTheDetailsOfAFactorReadWhileItWasStillStored(bool $all): void
    {
        $customerId = $this->customerId();
        $details = new class implements FactorDetailsProviderInterface {
            public function detailsOf(FactorInterface $factor): array
            {
                $connection = Objects::connection();
                $stored = $connection->fetchOne(
                    $connection->select()
                        ->from(Objects::table('hryvinskyi_customer_sign_in_factor'), ['label'])
                        ->where('factor_id = ?', $factor->getFactorId())
                );

                return ['Stored as' => $stored ?: 'nothing'];
            }
        };
        $listener = new class implements FactorChangeListenerInterface {
            /** @var list<string> */
            public array $heard = [];

            public function added(FactorInterface $factor, array $details): void
            {
                $this->heard[] = 'added: ' . implode(', ', $details);
            }

            public function removed(FactorInterface $factor, RemovalActor $actor, array $details): void
            {
                $this->heard[] = 'removed: ' . implode(', ', $details);
            }

            public function recoveryCodeUsed(int $customerId): void
            {
            }
        };
        $enrolment = $this->enrolmentWith(['details' => $details, 'listeners' => $listener]);
        $factorId = $enrolment->enrol($customerId, EnforcingTestMethod::CODE, 'My phone', $this->writer())
            ->getFactor()
            ->getFactorId();

        if ($all) {
            $enrolment->removeAll($customerId, RemovalActor::Customer);
        } else {
            $enrolment->remove($customerId, $factorId, RemovalActor::Customer);
        }

        self::assertSame(['added: My phone', 'removed: My phone'], $listener->heard);
        self::assertSame([], $this->factors()->listFor($customerId));
    }

    /**
     * The id of the customer's recovery factor
     *
     * @param int $customerId
     * @return int
     */
    private function recoveryFactorId(int $customerId): int
    {
        foreach ($this->factors()->listFor($customerId) as $factor) {
            if ($factor->getMethodCode() === 'recovery') {
                return $factor->getFactorId();
            }
        }
        self::fail('The customer has no recovery codes.');
    }

    /**
     * The labels of the customer's factors, sorted, with the recovery codes named by their method
     *
     * @param int $customerId
     * @return list<string>
     */
    private function labelsAndRecovery(int $customerId): array
    {
        $labels = array_map(
            static fn (FactorInterface $factor): string => $factor->getMethodCode() === 'recovery'
                ? 'recovery'
                : $factor->getLabel(),
            $this->factors()->listFor($customerId)
        );
        sort($labels);

        return $labels;
    }

    /**
     * Count the stored recovery codes of a factor
     *
     * @param int $factorId
     * @return int
     */
    private function codeRows(int $factorId): int
    {
        $connection = Objects::connection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from(Objects::table('hryvinskyi_customer_sign_in_recovery_code'), ['COUNT(*)'])
                ->where('factor_id = ?', $factorId)
        );

        return is_numeric($count) ? (int) $count : -1;
    }

    /**
     * A writer with nothing of its own to store
     *
     * @return FactorDataWriterInterface
     */
    private function writer(): FactorDataWriterInterface
    {
        return new class implements FactorDataWriterInterface {
            public function write(FactorInterface $factor): void
            {
            }
        };
    }

    /**
     * An enrolment the container builds with some collaborators of the test's own
     *
     * @param array<string, object> $collaborators
     * @return FactorEnrolment
     */
    private function enrolmentWith(array $collaborators): FactorEnrolment
    {
        $enrolment = Bootstrap::getObjectManager()->create(FactorEnrolment::class, $collaborators);
        self::assertInstanceOf(FactorEnrolment::class, $enrolment);

        return $enrolment;
    }

    private function enrolment(): FactorEnrolmentInterface
    {
        return Objects::get(FactorEnrolmentInterface::class);
    }

    private function factors(): CustomerFactorsInterface
    {
        return Objects::get(CustomerFactorsInterface::class);
    }

    private function customerId(): int
    {
        return Objects::fixtureId('customer');
    }
}
