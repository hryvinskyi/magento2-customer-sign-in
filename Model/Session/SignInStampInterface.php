<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Session;

/**
 * The record, in the customer session, of the last sign-in that proved identity
 *
 * It names the customer and the moment. Only a sign-in that proved who the customer is writes it; a session opened
 * without such a proof leaves it as it was, so it can never be taken for a recent sign-in of that session's customer.
 */
interface SignInStampInterface
{
    /**
     * Record that a customer just proved their identity
     *
     * @param int $customerId
     * @param \DateTimeImmutable $at
     * @return void
     */
    public function record(int $customerId, \DateTimeImmutable $at): void;

    /**
     * Get the customer of the recorded sign-in
     *
     * @return int|null Null when nothing is recorded
     */
    public function customerId(): ?int;

    /**
     * Get the moment of the recorded sign-in, in UTC
     *
     * @return \DateTimeImmutable|null Null when nothing is recorded
     */
    public function recordedAt(): ?\DateTimeImmutable;

    /**
     * Forget the recorded sign-in
     *
     * @return void
     */
    public function clear(): void;
}
