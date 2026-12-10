<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

use Hryvinskyi\CustomerSignIn\Model\PendingSignIn;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInAbsence;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInStoreInterface;

/**
 * The pending sign-in of one session, kept in memory
 *
 * A reservation counts one entry of the pending sign-in it names while entries are left, the way the table's
 * conditional update does; the test can make every reservation fail, as a parallel request that took the last entry
 * would. One closed with every entry used is answered as used up until the session forgets it, as the store does.
 */
class PendingSignInStoreFake implements PendingSignInStoreInterface
{
    /**
     * @var PendingSignIn|null
     */
    public ?PendingSignIn $current = null;

    /**
     * @var bool
     */
    public bool $refuseReservations = false;

    /**
     * Whether the current pending sign-in has outlived its lifetime: every lookup answers that it expired until it is
     * closed, as the store does
     *
     * @var bool
     */
    public bool $outlived = false;

    /**
     * @var bool
     */
    private bool $usedUp = false;

    /**
     * @var int
     */
    private int $nextId = 1;

    /**
     * @param ClockFake $clock
     * @param int $maxEntries
     */
    public function __construct(
        private readonly ClockFake $clock,
        private readonly int $maxEntries = 5
    ) {
    }

    /**
     * @inheritDoc
     */
    public function start(int $customerId, int $websiteId, string $firstMethod): PendingSignIn
    {
        $this->usedUp = false;
        $this->current = new PendingSignIn(
            $this->nextId++,
            $customerId,
            $websiteId,
            $firstMethod,
            $this->clock->now(),
            0,
            $this->maxEntries
        );

        return $this->current;
    }

    /**
     * @inheritDoc
     */
    public function get(): PendingSignIn|PendingSignInAbsence
    {
        if ($this->current !== null && $this->outlived) {
            return PendingSignInAbsence::Expired;
        }
        if ($this->usedUp) {
            return PendingSignInAbsence::UsedUp;
        }

        return $this->current ?? PendingSignInAbsence::None;
    }

    /**
     * @inheritDoc
     */
    public function reserveEntry(PendingSignIn $pending): bool
    {
        $current = $this->current;
        if ($this->refuseReservations
            || $current === null
            || $current->getPendingId() !== $pending->getPendingId()
            || $current->getEntriesUsed() >= $current->getMaxEntries()
        ) {
            return false;
        }
        $this->current = new PendingSignIn(
            $current->getPendingId(),
            $current->getCustomerId(),
            $current->getWebsiteId(),
            $current->getFirstMethodCode(),
            $current->getStartedAt(),
            $current->getEntriesUsed() + 1,
            $current->getMaxEntries()
        );

        return true;
    }

    /**
     * @inheritDoc
     */
    public function discard(): void
    {
        $this->current = null;
        $this->outlived = false;
        $this->usedUp = false;
    }

    /**
     * @inheritDoc
     */
    public function close(PendingSignIn $pending): void
    {
        if ($this->current !== null && $this->current->getPendingId() === $pending->getPendingId()) {
            $this->usedUp = $this->current->attemptsLeft() === 0;
            $this->current = null;
        }
    }
}
