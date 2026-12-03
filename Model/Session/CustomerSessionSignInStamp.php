<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Session;

use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;

/**
 * Keeps the sign-in stamp in the customer session as the customer id and a Unix time
 */
class CustomerSessionSignInStamp implements SignInStampInterface
{
    /**
     * The customer session key that holds the stamp
     */
    public const SESSION_KEY = 'hryvinskyi_customer_sign_in_stamp';

    /**
     * @param Session $session Read through, which starts the session and binds its storage
     * @param Storage $storage The customer session's data, written here: the session writes only through magic
     *     methods
     * @param \DateTimeImmutableFactory $dates
     */
    public function __construct(
        private readonly Session $session,
        private readonly Storage $storage,
        private readonly \DateTimeImmutableFactory $dates
    ) {
    }

    /**
     * @inheritDoc
     */
    public function record(int $customerId, \DateTimeImmutable $at): void
    {
        $this->session->start();
        $this->storage->setData(self::SESSION_KEY, ['customer_id' => $customerId, 'at' => $at->getTimestamp()]);
    }

    /**
     * @inheritDoc
     */
    public function customerId(): ?int
    {
        return $this->stamp()['customer_id'] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function recordedAt(): ?\DateTimeImmutable
    {
        $at = $this->stamp()['at'] ?? null;

        return $at === null ? null : $this->dates->create(['datetime' => '@' . $at]);
    }

    /**
     * @inheritDoc
     */
    public function clear(): void
    {
        $this->session->start();
        $this->storage->unsetData(self::SESSION_KEY);
    }

    /**
     * The stamp, when the session holds a well-formed one
     *
     * @return array{customer_id: int, at: int}|array{}
     */
    private function stamp(): array
    {
        $stamp = $this->session->getData(self::SESSION_KEY);
        if (!is_array($stamp) || !is_int($stamp['customer_id'] ?? null) || !is_int($stamp['at'] ?? null)) {
            return [];
        }

        return ['customer_id' => $stamp['customer_id'], 'at' => $stamp['at']];
    }
}
