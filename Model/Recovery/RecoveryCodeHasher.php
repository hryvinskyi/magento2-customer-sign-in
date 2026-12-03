<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Recovery;

use Hryvinskyi\VerificationCode\Api\KeyedHasherInterface;

/**
 * The keyed hash a recovery code is kept as
 *
 * The hash binds the code to its customer, so a code is never another customer's, and only the deployment key can
 * produce it, so the stored hashes alone give nobody a code.
 */
class RecoveryCodeHasher
{
    /**
     * @param KeyedHasherInterface $hasher
     */
    public function __construct(private readonly KeyedHasherInterface $hasher)
    {
    }

    /**
     * The hash of a customer's normalised code
     *
     * @param int $customerId
     * @param string $normalised
     * @return string
     */
    public function hash(int $customerId, string $normalised): string
    {
        return $this->hasher->hash($this->value($customerId, $normalised));
    }

    /**
     * Whether a stored hash is the hash of a customer's normalised code
     *
     * @param int $customerId
     * @param string $normalised
     * @param string $hash
     * @return bool
     */
    public function matches(int $customerId, string $normalised, string $hash): bool
    {
        return $this->hasher->matches($this->value($customerId, $normalised), $hash);
    }

    /**
     * The value that is hashed: the code bound to its customer
     *
     * @param int $customerId
     * @param string $normalised
     * @return string
     */
    private function value(int $customerId, string $normalised): string
    {
        return $customerId . ':' . $normalised;
    }
}
