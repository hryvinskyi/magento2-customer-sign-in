<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Model\ResourceModel;

use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\CustomerSignIn\Model\PendingSignIn;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInAbsence;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInStoreInterface;
use Hryvinskyi\CustomerSignIn\Test\Integration\Fixture\Objects;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The pending sign-in kept in its table and found through the session's token: the database counts its entries,
 * and its lifetime ends it, which every lookup reports as an expiry until it is closed
 */
#[DbIsolation(true)]
class PendingSignInStoreTest extends TestCase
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

    #[
        Config('customer_sign_in/general/pending_attempts', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        DataFixture(CustomerFixture::class, as: 'customer')
    ]
    public function testTheLastEntryIsReservedOnceEvenForAValueReadBeforeIt(): void
    {
        $store = $this->store();
        $store->start($this->customerId(), 1, 'password');
        $pending = $store->get();
        self::assertInstanceOf(PendingSignIn::class, $pending);

        self::assertSame([true, false], [$store->reserveEntry($pending), $store->reserveEntry($pending)]);
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAPendingSignInIsFoundUntilItsLifetimeEndsAndIsThenExpiredForEveryLookupUntilClosed(): void
    {
        $this->at('2026-12-02 10:00:00');
        $this->store()->start($this->customerId(), 1, 'password');

        $this->at('2026-12-02 10:09:59');
        $justBefore = $this->store()->get();
        $this->at('2026-12-02 10:10:00');
        $lookups = [$this->store()->get(), $this->store()->get()];

        self::assertInstanceOf(PendingSignIn::class, $justBefore);
        self::assertSame($this->customerId(), $justBefore->getCustomerId());
        self::assertSame(
            [PendingSignInAbsence::Expired, PendingSignInAbsence::Expired],
            $lookups,
            'A lookup leaves it as it found it: the next one is told it expired too.'
        );

        $this->store()->discard();

        self::assertSame(PendingSignInAbsence::None, $this->store()->get(), 'Once closed, nothing finishes it.');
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
     * A store built now, so it holds the clock set last
     *
     * @return PendingSignInStoreInterface
     */
    private function store(): PendingSignInStoreInterface
    {
        return Objects::create(PendingSignInStoreInterface::class);
    }

    private function customerId(): int
    {
        return Objects::fixtureId('customer');
    }
}
