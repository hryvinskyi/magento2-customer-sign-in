<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Model\ResourceModel;

use Hryvinskyi\CustomerSignIn\Model\FactorStoreInterface;
use Hryvinskyi\CustomerSignIn\Model\ResourceModel\FactorStore;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\Config\ConfigOptionsListConstants;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\App\ResourceConnection\ConnectionFactory;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A customer's factors read to decide an enrolment or a removal hold the customer on the real database until that
 * transaction ends, so a second request for the same customer waits for the first one's outcome before it decides,
 * also when the customer has no factor yet
 *
 * Runs outside the test's own transaction, with a second database connection playing the other request: inside the
 * test's transaction the rows would be the test's own uncommitted inserts, which another connection cannot lock
 * whether or not the store locked them.
 */
#[DbIsolation(false)]
class FactorStoreTest extends TestCase
{
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheFactorsReadForADecisionStayLockedUntilTheTransactionEnds(): void
    {
        $customerId = Objects::fixtureId('customer');
        $store = Objects::get(FactorStoreInterface::class);
        $store->add($customerId, 'any_method', 'My phone', new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $otherRequest = $this->secondConnection();
        $connection = Objects::connection();

        $connection->beginTransaction();
        try {
            $read = $store->listLockedFor($customerId);
            $whileHeld = $this->canLock($otherRequest, $customerId);
        } finally {
            $connection->rollBack();
        }
        $afterwards = $this->canLock($otherRequest, $customerId);

        self::assertSame(['My phone'], array_map(static fn ($factor): string => $factor->getLabel(), $read));
        self::assertSame(
            [false, true],
            [$whileHeld, $afterwards],
            'Another request may lock the rows only once the transaction that read them has ended.'
        );
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACustomerWithNoFactorIsHeldTooSoTwoFirstEnrolmentsWaitForEachOther(): void
    {
        $customerId = Objects::fixtureId('customer');
        $store = Objects::get(FactorStoreInterface::class);
        $otherRequest = $this->secondConnection();
        $connection = Objects::connection();

        $connection->beginTransaction();
        try {
            $read = $store->listLockedFor($customerId);
            $whileHeld = $this->canLock($otherRequest, $customerId);
        } finally {
            $connection->rollBack();
        }

        self::assertSame([], $read);
        self::assertFalse($whileHeld, 'A customer with no factor is held as well, so a second request waits.');
    }

    /**
     * Whether a connection can lock the customer's record at once, without waiting
     *
     * A locked row is skipped rather than waited for, so the record can be locked when it comes back. The databases
     * the platform supports skip locked rows alike, while each answers a refused lock with an error of its own.
     *
     * @param AdapterInterface $connection
     * @param int $customerId
     * @return bool
     */
    private function canLock(AdapterInterface $connection, int $customerId): bool
    {
        $connection->beginTransaction();
        try {
            $rows = $connection->fetchCol(
                sprintf(
                    'SELECT entity_id FROM %s WHERE entity_id = ? FOR UPDATE SKIP LOCKED',
                    $connection->quoteIdentifier(Objects::table('customer_entity'))
                ),
                [$customerId]
            );

            return $rows !== [];
        } finally {
            $connection->rollBack();
        }
    }

    /**
     * A connection of its own to the test database, as another request would hold
     *
     * @return AdapterInterface
     */
    private function secondConnection(): AdapterInterface
    {
        $config = Objects::get(DeploymentConfig::class)
            ->get(ConfigOptionsListConstants::CONFIG_PATH_DB_CONNECTION_DEFAULT);
        self::assertIsArray($config);
        $connection = Objects::get(ConnectionFactory::class)->create($config);
        self::assertInstanceOf(AdapterInterface::class, $connection);

        return $connection;
    }
}
