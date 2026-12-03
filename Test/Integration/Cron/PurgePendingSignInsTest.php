<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Cron;

use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\CustomerSignIn\Cron\PurgePendingSignIns;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInStoreInterface;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The daily purge deletes the pending sign-ins started more than a day ago, and only those
 */
#[DbIsolation(true)]
class PurgePendingSignInsTest extends TestCase
{
    /**
     * @var FixedUtcTime|null
     */
    private ?FixedUtcTime $time = null;

    protected function tearDown(): void
    {
        $this->time?->restore();
        $this->time = null;
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testOnlyPendingSignInsStartedMoreThanADayAgoAreDeleted(): void
    {
        $customerId = Objects::fixtureId('customer');

        $this->at('2026-12-01 09:59:59');
        $older = Objects::create(PendingSignInStoreInterface::class)->start($customerId, 1, 'password');
        $this->at('2026-12-01 10:00:00');
        $dayOld = Objects::create(PendingSignInStoreInterface::class)->start($customerId, 1, 'password');

        $this->at('2026-12-02 10:00:00');
        Objects::create(PurgePendingSignIns::class)->execute();

        self::assertSame(
            [$dayOld->getPendingId()],
            $this->pendingIds([$older->getPendingId(), $dayOld->getPendingId()])
        );
    }

    /**
     * Set the application's time
     *
     * @param string $utc
     * @return void
     */
    private function at(string $utc): void
    {
        $this->time?->restore();
        $this->time = FixedUtcTime::setTo($utc);
    }

    /**
     * The pending sign-ins of a list that still have a row
     *
     * @param list<int> $ids
     * @return list<int>
     */
    private function pendingIds(array $ids): array
    {
        $connection = Objects::connection();
        $found = $connection->fetchCol(
            $connection->select()
                ->from(Objects::table('hryvinskyi_customer_sign_in_pending'), ['pending_id'])
                ->where('pending_id IN (?)', $ids)
                ->order('pending_id')
        );

        return array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $found));
    }
}
