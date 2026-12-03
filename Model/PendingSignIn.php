<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

/**
 * A sign-in whose first step passed and whose second step is due, as it was read from its store
 *
 * It lives for a lifetime counted from its start and allows a number of second-step entries. The count of entries
 * used is what the store held when it was read: parallel requests can have reserved more since, so the store, not
 * this value, decides whether one more entry is left.
 */
class PendingSignIn
{
    /**
     * @param int $pendingId
     * @param int $customerId
     * @param int $websiteId
     * @param string $firstMethodCode
     * @param \DateTimeImmutable $startedAt
     * @param int $entriesUsed
     * @param int $maxEntries
     */
    public function __construct(
        private readonly int $pendingId,
        private readonly int $customerId,
        private readonly int $websiteId,
        private readonly string $firstMethodCode,
        private readonly \DateTimeImmutable $startedAt,
        private readonly int $entriesUsed,
        private readonly int $maxEntries
    ) {
    }

    /**
     * Get the id of its row
     *
     * @return int
     */
    public function getPendingId(): int
    {
        return $this->pendingId;
    }

    /**
     * Get the customer whose sign-in waits
     *
     * @return int
     */
    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    /**
     * Get the website the sign-in was started on
     *
     * @return int
     */
    public function getWebsiteId(): int
    {
        return $this->websiteId;
    }

    /**
     * Get the method of the first step
     *
     * @return string
     */
    public function getFirstMethodCode(): string
    {
        return $this->firstMethodCode;
    }

    /**
     * Get the moment the first step passed, in UTC
     *
     * @return \DateTimeImmutable
     */
    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    /**
     * Get the number of entries used when it was read
     *
     * @return int
     */
    public function getEntriesUsed(): int
    {
        return $this->entriesUsed;
    }

    /**
     * Get the number of entries it allows
     *
     * @return int
     */
    public function getMaxEntries(): int
    {
        return $this->maxEntries;
    }

    /**
     * Get the number of entries left when it was read
     *
     * @return int
     */
    public function attemptsLeft(): int
    {
        return max(0, $this->maxEntries - $this->entriesUsed);
    }

    /**
     * Get the number of entries left once one more is used
     *
     * @return int
     */
    public function attemptsLeftAfterOneMore(): int
    {
        return max(0, $this->maxEntries - $this->entriesUsed - 1);
    }

    /**
     * Whether its lifetime has ended at a moment
     *
     * It ends the very second the lifetime is over: a sign-in started at 10:00:00 with ten minutes is over at
     * 10:10:00.
     *
     * @param \DateTimeImmutable $now
     * @param int $lifetimeSeconds
     * @return bool
     */
    public function isExpiredAt(\DateTimeImmutable $now, int $lifetimeSeconds): bool
    {
        return $now->getTimestamp() >= $this->startedAt->getTimestamp() + $lifetimeSeconds;
    }
}
