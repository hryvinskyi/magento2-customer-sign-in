<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Plugin\Integration;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\EnforcingTestMethod;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\TestMethods;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SecondStepSetUpRequiredException;
use Hryvinskyi\CustomerSignInApi\Api\Exception\VerificationRequiredException;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Exception\AuthenticationException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\GraphQl\Service\GraphQlRequest;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A customer access token asked for with the right password: the platform's token service refuses it to a customer
 * with a second step and to a customer the store requires one from who has not set it up, the GraphQL mutation
 * answers such a refusal as an authentication error with its message, and a customer without a second step whom the
 * store does not require one from gets their token
 */
#[DbIsolation(true)]
class CustomerTokenTest extends TestCase
{
    /**
     * The password the customer data fixture gives every customer
     */
    private const PASSWORD = 'password';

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
        Objects::get(PasswordCheckRegistry::class)->_resetState();
    }

    protected function tearDown(): void
    {
        Objects::get(PasswordCheckRegistry::class)->_resetState();
        $this->methods->restore();
    }

    #[AppArea('webapi_rest'), DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACustomerWithASecondStepGetsNoTokenByPassword(): void
    {
        $this->enrolSecondStep(Objects::fixtureId('customer'));

        $this->expectException(VerificationRequiredException::class);

        $this->tokens()->createCustomerAccessToken(Objects::fixtureEmail('customer'), self::PASSWORD);
    }

    #[
        AppArea('webapi_rest'),
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(CustomerFixture::class, ['group_id' => self::GENERAL], 'customer')
    ]
    public function testACustomerTheStoreRequiresASecondStepFromGetsNoTokenUntilTheySetOneUp(): void
    {
        try {
            $this->tokens()->createCustomerAccessToken(Objects::fixtureEmail('customer'), self::PASSWORD);
            self::fail('A token was issued to a customer who has not set up the second step the store requires.');
        } catch (AuthenticationException $refusal) {
            self::assertSame(
                [
                    SecondStepSetUpRequiredException::class,
                    "Your store requires a second sign-in step. Sign in on the store's website and add one.",
                ],
                [$refusal::class, $refusal->getMessage()]
            );
        }
    }

    #[AppArea('webapi_rest'), DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACustomerWithoutASecondStepGetsATokenByPassword(): void
    {
        $token = $this->tokens()->createCustomerAccessToken(Objects::fixtureEmail('customer'), self::PASSWORD);

        self::assertNotSame('', $token);
    }

    #[AppArea('graphql'), DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheGraphQlTokenMutationAnswersAnAuthenticationErrorThatAsksForTheSecondStep(): void
    {
        $this->enrolSecondStep(Objects::fixtureId('customer'));

        // The values are written into the mutation: the test request serializes its variables twice
        $response = Objects::create(GraphQlRequest::class)->send(sprintf(
            'mutation { generateCustomerToken(email: %s, password: %s) { token } }',
            (string) json_encode(Objects::fixtureEmail('customer')),
            (string) json_encode(self::PASSWORD)
        ));
        $content = $response->getContent();
        self::assertIsString($content);
        $body = Objects::get(Json::class)->unserialize($content);

        self::assertSame(
            [
                'message' => (new VerificationRequiredException())->getMessage(),
                'category' => 'graphql-authentication',
                'token' => null,
            ],
            [
                'message' => self::at($body, 'errors', 0, 'message'),
                'category' => self::at($body, 'errors', 0, 'extensions', 'category'),
                'token' => self::at($body, 'data', 'generateCustomerToken', 'token'),
            ]
        );
    }

    /**
     * The value at a path of nested arrays, or null when the path is not there
     *
     * @param mixed $value
     * @param string|int ...$path
     * @return mixed
     */
    private static function at(mixed $value, string|int ...$path): mixed
    {
        foreach ($path as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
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

    private function tokens(): CustomerTokenServiceInterface
    {
        return Objects::get(CustomerTokenServiceInterface::class);
    }
}
