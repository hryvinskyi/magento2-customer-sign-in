<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\ResourceModel;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignIn\Model\PendingSignIn;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInAbsence;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInFactory;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInLimitsInterface;
use Hryvinskyi\CustomerSignIn\Model\PendingSignInStoreInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;
use Magento\Framework\App\ResourceConnection;

/**
 * Keeps pending sign-ins as rows of the pending table, and only a random token in the customer session
 *
 * The session holds 32 random bytes in hex; the row holds their SHA-256, so the table alone finishes no sign-in. The
 * entries are counted by the row, not the session: an entry is reserved by one conditional UPDATE, so requests that
 * run in parallel on one session, each having read the same count, can still not use more entries than the row
 * allows. Session storage offers no such increment, and Magento's session locking is often switched off.
 *
 * A row is closed, never deleted, when its sign-in ends; the daily purge deletes it later. The session keeps its
 * token after a close, so a row closed with every entry used still tells the session why its sign-in ended; a discard
 * also takes the token out of the session, so that a cancelled, replaced or finished sign-in leaves nothing to tell.
 */
class PendingSignInStore implements PendingSignInStoreInterface
{
    public const TABLE = 'hryvinskyi_customer_sign_in_pending';

    /**
     * The customer session key that holds the token
     */
    public const SESSION_KEY = 'hryvinskyi_customer_sign_in_pending';

    private const TOKEN_BYTES = 32;

    /**
     * @param ResourceConnection $resource
     * @param Session $session Read through, which starts the session and binds its storage
     * @param Storage $storage The customer session's data, written here: the session writes only through magic
     *     methods
     * @param PendingSignInLimitsInterface $settings
     * @param UtcClockInterface $clock
     * @param PendingSignInFactory $pendings
     * @param RowValues $values
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly Session $session,
        private readonly Storage $storage,
        private readonly PendingSignInLimitsInterface $settings,
        private readonly UtcClockInterface $clock,
        private readonly PendingSignInFactory $pendings,
        private readonly RowValues $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function start(int $customerId, int $websiteId, string $firstMethod): PendingSignIn
    {
        $now = $this->clock->now();
        $connection = $this->resource->getConnection();
        $this->discard();

        $token = bin2hex(random_bytes(self::TOKEN_BYTES));
        $maxEntries = $this->settings->pendingAttempts($websiteId);
        $connection->insert($this->table(), [
            'token_hash' => $this->tokenHash($token),
            'customer_id' => $customerId,
            'website_id' => $websiteId,
            'first_method_code' => $firstMethod,
            'started_at' => $this->values->dateTime($now),
            'entries_used' => 0,
            'max_entries' => $maxEntries,
        ]);
        $pendingId = $this->values->insertedId($connection);
        $this->storage->setData(self::SESSION_KEY, $token);

        return $this->pendings->create([
            'pendingId' => $pendingId,
            'customerId' => $customerId,
            'websiteId' => $websiteId,
            'firstMethodCode' => $firstMethod,
            'startedAt' => $this->values->moment($this->values->dateTime($now)),
            'entriesUsed' => 0,
            'maxEntries' => $maxEntries,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function get(): PendingSignIn|PendingSignInAbsence
    {
        $token = $this->sessionToken();
        if ($token === null) {
            return PendingSignInAbsence::None;
        }
        $connection = $this->resource->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from($this->table())
                ->where('token_hash = ?', $this->tokenHash($token))
        );
        if (!is_array($row)) {
            return PendingSignInAbsence::None;
        }
        $pending = $this->pendings->create([
            'pendingId' => (int) $this->values->text($row, 'pending_id'),
            'customerId' => (int) $this->values->text($row, 'customer_id'),
            'websiteId' => (int) $this->values->text($row, 'website_id'),
            'firstMethodCode' => $this->values->text($row, 'first_method_code'),
            'startedAt' => $this->values->moment($this->values->text($row, 'started_at')),
            'entriesUsed' => (int) $this->values->text($row, 'entries_used'),
            'maxEntries' => (int) $this->values->text($row, 'max_entries'),
        ]);
        if (($row['closed_at'] ?? null) !== null) {
            return $pending->attemptsLeft() === 0 ? PendingSignInAbsence::UsedUp : PendingSignInAbsence::None;
        }
        $lifetime = $this->settings->pendingLifetimeSeconds($pending->getWebsiteId());
        if ($pending->isExpiredAt($this->clock->now(), $lifetime)) {
            return PendingSignInAbsence::Expired;
        }

        return $pending;
    }

    /**
     * @inheritDoc
     */
    public function discard(): void
    {
        $token = $this->sessionToken();
        if ($token === null) {
            return;
        }
        $this->resource->getConnection()->update(
            $this->table(),
            ['closed_at' => $this->values->dateTime($this->clock->now())],
            ['token_hash = ?' => $this->tokenHash($token), 'closed_at IS NULL']
        );
        $this->storage->unsetData(self::SESSION_KEY);
    }

    /**
     * @inheritDoc
     */
    public function reserveEntry(PendingSignIn $pending): bool
    {
        $now = $this->clock->now();
        $lifetime = $this->settings->pendingLifetimeSeconds($pending->getWebsiteId());
        $connection = $this->resource->getConnection();
        $statement = $connection->query(
            sprintf(
                'UPDATE %s SET entries_used = entries_used + 1'
                . ' WHERE pending_id = :pending_id AND closed_at IS NULL'
                . ' AND entries_used < max_entries AND started_at > :started_after',
                $connection->quoteIdentifier($this->table())
            ),
            [
                'pending_id' => $pending->getPendingId(),
                'started_after' => $this->values->dateTime($now->setTimestamp($now->getTimestamp() - $lifetime)),
            ]
        );

        return $statement->rowCount() === 1;
    }

    /**
     * @inheritDoc
     */
    public function close(PendingSignIn $pending): void
    {
        $this->resource->getConnection()->update(
            $this->table(),
            ['closed_at' => $this->values->dateTime($this->clock->now())],
            ['pending_id = ?' => $pending->getPendingId(), 'closed_at IS NULL']
        );
    }

    /**
     * The token the session holds
     *
     * @return string|null
     */
    private function sessionToken(): ?string
    {
        $token = $this->session->getData(self::SESSION_KEY);

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * The hash a token's row is found by
     *
     * @param string $token
     * @return string
     */
    private function tokenHash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * The table's name, with the installation's table prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE);
    }
}
