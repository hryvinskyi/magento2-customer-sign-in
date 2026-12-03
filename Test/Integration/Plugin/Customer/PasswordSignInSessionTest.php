<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Plugin\Customer;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignIn\Model\PendingSignIn;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInStoreInterface;
use Hryvinskyi\CustomerSignIn\Model\Session\SignInStampInterface;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\EnforcingTestMethod;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\TestMethods;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\ParkedSignInInterface;
use Hryvinskyi\CustomerSignInApi\Api\RecentSignInInterface;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Visitor;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The platform's own customer session, with the module's plugins in place: a session opened without a password
 * check (an administrator signed in as the customer, a switch of store view) opens with no second step and is never
 * recent; a password sign-in is parked when the customer has a second step, leaving the guest session without the
 * customer's data the password check's login event wrote and the visitor bound to nobody, and opens as a recent
 * sign-in when not, until the customer signs out
 */
#[DbIsolation(true), AppArea('frontend')]
class PasswordSignInSessionTest extends TestCase
{
    /**
     * The password the customer data fixture gives every customer
     */
    private const PASSWORD = 'password';

    /**
     * Shows catalog prices including tax, which makes the customer's tax data worth keeping in the session
     */
    private const DISPLAY_PRICES_INCLUDING_TAX = 2;

    /**
     * @var TestMethods
     */
    private TestMethods $methods;

    protected function setUp(): void
    {
        $this->methods = TestMethods::install();
        Objects::get(PasswordCheckRegistry::class)->_resetState();
    }

    protected function tearDown(): void
    {
        $this->session()->logout();
        Objects::get(SignInStampInterface::class)->clear();
        Objects::get(PasswordCheckRegistry::class)->_resetState();
        $this->methods->restore();
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testASessionOpenedWithoutAPasswordCheckNeedsNoSecondStepAndIsNotRecent(): void
    {
        $customerId = Objects::fixtureId('customer');
        $this->enrolSecondStep($customerId);

        self::assertTrue($this->session()->loginById($customerId));

        self::assertTrue($this->session()->isLoggedIn());
        self::assertSame($customerId, (int) $this->session()->getCustomerId());
        self::assertFalse(Objects::get(RecentSignInInterface::class)->isRecent());
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAPasswordSignInOfACustomerWithASecondStepIsParked(): void
    {
        $customerId = Objects::fixtureId('customer');
        $this->enrolSecondStep($customerId);

        $this->session()->setCustomerDataAsLoggedIn(
            Objects::get(AccountManagementInterface::class)->authenticate(
                Objects::fixtureEmail('customer'),
                self::PASSWORD
            )
        );

        self::assertFalse($this->session()->isLoggedIn());
        $pending = Objects::get(PendingSignInStoreInterface::class)->get();
        self::assertInstanceOf(PendingSignIn::class, $pending);
        self::assertSame([$customerId, 'password'], [$pending->getCustomerId(), $pending->getFirstMethodCode()]);
        self::assertTrue(Objects::get(ParkedSignInInterface::class)->isParkedInThisRequest());
    }

    #[
        Cache('full_page', true),
        Config('tax/display/type', self::DISPLAY_PRICES_INCLUDING_TAX, ScopeInterface::SCOPE_STORE, 'default'),
        DataFixture(CustomerFixture::class, ['addresses' => [[]]], as: 'customer')
    ]
    public function testAParkedPasswordSignInLeavesNoTraceOfTheCustomerInTheGuestSession(): void
    {
        $customerId = Objects::fixtureId('customer');
        $this->enrolSecondStep($customerId);
        $visitor = Objects::get(Visitor::class);
        $visitor->unsetData();
        $this->session()->setBeforeAuthUrl('https://example.com/checkout/');
        $beforeAuthUrl = $this->session()->getData('before_auth_url');

        $customer = Objects::get(AccountManagementInterface::class)->authenticate(
            Objects::fixtureEmail('customer'),
            self::PASSWORD
        );
        $afterPasswordCheck = $this->traces($visitor);
        $this->session()->setCustomerDataAsLoggedIn($customer);

        self::assertSame(
            [true, true, true, $customerId],
            $afterPasswordCheck,
            'The password check left the customer\'s tax class, tax addresses and visitor binding behind'
        );
        self::assertFalse($this->session()->isLoggedIn());
        self::assertSame([false, false, false, null], $this->traces($visitor), 'What remains after the park');
        self::assertSame($beforeAuthUrl, $this->session()->getData('before_auth_url'), 'The page to return to');
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAPasswordSignInWithoutASecondStepIsRecentUntilTheCustomerSignsOut(): void
    {
        $customerId = Objects::fixtureId('customer');

        $this->session()->setCustomerDataAsLoggedIn(
            Objects::get(AccountManagementInterface::class)->authenticate(
                Objects::fixtureEmail('customer'),
                self::PASSWORD
            )
        );
        $recentAfterPassword = Objects::get(RecentSignInInterface::class)->isRecent();
        // What follows is a later request, which has verified no password
        Objects::get(PasswordCheckRegistry::class)->_resetState();
        $this->session()->logout();
        $this->session()->loginById($customerId);

        self::assertTrue($recentAfterPassword, 'A password sign-in is recent');
        self::assertTrue($this->session()->isLoggedIn());
        self::assertFalse(
            Objects::get(RecentSignInInterface::class)->isRecent(),
            'A session opened again without a proof after signing out is not recent'
        );
    }

    /**
     * Give the customer a factor that makes a second step due
     *
     * @param int $customerId
     * @return void
     */
    private function enrolSecondStep(int $customerId): void
    {
        Objects::get(FactorEnrolmentInterface::class)->enrol(
            $customerId,
            EnforcingTestMethod::CODE,
            'My phone',
            new class implements FactorDataWriterInterface {
                public function write(FactorInterface $factor): void
                {
                }
            }
        );
    }

    /**
     * Which of the customer's tax class, default tax billing and shipping addresses the session holds, and the
     * customer the visitor's stored row is bound to
     *
     * @param Visitor $visitor
     * @return array{bool, bool, bool, int|null}
     */
    private function traces(Visitor $visitor): array
    {
        $visitorId = $visitor->getId();
        $connection = Objects::connection();
        $boundTo = $connection->fetchOne(
            $connection->select()
                ->from(Objects::table('customer_visitor'), ['customer_id'])
                ->where('visitor_id = ?', is_numeric($visitorId) ? (int) $visitorId : 0)
        );

        return [
            $this->session()->getData('customer_tax_class_id') !== null,
            $this->session()->getData('default_tax_billing_address') !== null,
            $this->session()->getData('default_tax_shipping_address') !== null,
            is_numeric($boundTo) ? (int) $boundTo : null,
        ];
    }

    private function session(): Session
    {
        return Objects::get(Session::class);
    }
}
