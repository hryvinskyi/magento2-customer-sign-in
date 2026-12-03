<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Model;

use Hryvinskyi\CustomerSignIn\Model\PendingSignInStoreInterface;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\EnforcingTestMethod;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\TestMethods;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Framework\Registry;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Deleting a customer deletes everything the sign-in engine keeps about them: factors, recovery codes and pending
 * sign-ins
 */
#[DbIsolation(true)]
class CustomerDeletionTest extends TestCase
{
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

    public function testNoRowOfTheCustomerRemainsAfterTheCustomerIsDeleted(): void
    {
        $customers = Objects::get(CustomerRepositoryInterface::class);
        $customer = Objects::get(CustomerInterfaceFactory::class)->create()
            ->setEmail('deleted.customer@example.com')
            ->setFirstname('Ann')
            ->setLastname('Deleted')
            ->setWebsiteId(1)
            ->setGroupId(1);
        $customerId = (int) $customers->save($customer)->getId();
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
        Objects::create(PendingSignInStoreInterface::class)->start($customerId, 1, 'password');
        $factorIds = $this->factorIds($customerId);
        $before = $this->rows($customerId, $factorIds);

        $registry = Objects::get(Registry::class);
        $registry->register('isSecureArea', true, true);
        try {
            $customers->deleteById($customerId);
        } finally {
            $registry->unregister('isSecureArea');
        }

        self::assertSame(['factors' => 2, 'recovery codes' => 10, 'pending sign-ins' => 1], $before);
        self::assertSame(
            ['factors' => 0, 'recovery codes' => 0, 'pending sign-ins' => 0],
            $this->rows($customerId, $factorIds)
        );
    }

    /**
     * Count the customer's rows in each table of the engine
     *
     * @param int $customerId
     * @param list<int> $factorIds
     * @return array{factors: int, 'recovery codes': int, 'pending sign-ins': int}
     */
    private function rows(int $customerId, array $factorIds): array
    {
        return [
            'factors' => $this->countRows('hryvinskyi_customer_sign_in_factor', 'customer_id', [$customerId]),
            'recovery codes' => $this->countRows('hryvinskyi_customer_sign_in_recovery_code', 'factor_id', $factorIds),
            'pending sign-ins' => $this->countRows('hryvinskyi_customer_sign_in_pending', 'customer_id', [$customerId]),
        ];
    }

    /**
     * @param int $customerId
     * @return list<int>
     */
    private function factorIds(int $customerId): array
    {
        $connection = Objects::connection();
        $found = $connection->fetchCol(
            $connection->select()
                ->from(Objects::table('hryvinskyi_customer_sign_in_factor'), ['factor_id'])
                ->where('customer_id = ?', $customerId)
        );

        return array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $found));
    }

    /**
     * @param string $table
     * @param string $column
     * @param list<int> $values
     * @return int
     */
    private function countRows(string $table, string $column, array $values): int
    {
        $connection = Objects::connection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from(Objects::table($table), ['COUNT(*)'])
                ->where($column . ' IN (?)', $values)
        );

        return is_numeric($count) ? (int) $count : -1;
    }
}
