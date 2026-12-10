<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

/**
 * The pending sign-in of the current session
 *
 * A session has at most one live pending sign-in. Its entries are reserved one at a time by the store itself, so
 * that requests running in parallel on one session cannot use more entries than it allows.
 */
interface PendingSignInStoreInterface
{
    /**
     * Start a pending sign-in for the current session, closing the one it had
     *
     * @param int $customerId
     * @param int $websiteId
     * @param string $firstMethod
     * @return PendingSignIn
     */
    public function start(int $customerId, int $websiteId, string $firstMethod): PendingSignIn;

    /**
     * Get the session's pending sign-in, or why there is none
     *
     * A lookup leaves the pending sign-in as it found it: one past its lifetime is answered as expired by every
     * lookup, until it is closed; one closed once every entry it allows was used is answered as used up by every
     * lookup, until the session forgets it (a discard, or a new pending sign-in).
     *
     * @return PendingSignIn|PendingSignInAbsence The open pending sign-in, or why there is none
     */
    public function get(): PendingSignIn|PendingSignInAbsence;

    /**
     * Close the session's pending sign-in, whatever state it is in, and forget it
     *
     * After it, a lookup finds none.
     *
     * @return void
     */
    public function discard(): void;

    /**
     * Reserve one entry of a pending sign-in
     *
     * @param PendingSignIn $pending
     * @return bool False when it has no entry left, was closed or outlived its lifetime
     */
    public function reserveEntry(PendingSignIn $pending): bool;

    /**
     * Close a pending sign-in, so that nothing finishes it any more
     *
     * The session still holds it: when every entry it allows was used, a lookup tells so.
     *
     * @param PendingSignIn $pending
     * @return void
     */
    public function close(PendingSignIn $pending): void;
}
