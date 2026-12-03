<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Recovery;

use Hryvinskyi\CustomerSignIn\Model\FactorStoreInterface;
use Hryvinskyi\CustomerSignIn\Model\Method\RecoveryMethod;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;

/**
 * Writes a customer's set of recovery codes: one recovery factor holding ten codes
 *
 * It writes and does not commit: the caller runs it inside its own transaction. The codes exist in clear only in
 * what it returns.
 */
class RecoverySet
{
    public const SIZE = 10;

    /**
     * The name the recovery factor is kept under
     */
    public const LABEL = 'Recovery codes';

    /**
     * @param FactorStoreInterface $factors
     * @param RecoveryCodeStoreInterface $codes
     * @param RecoveryCodeGeneratorInterface $generator
     * @param RecoveryCodeHasher $hasher
     * @param RecoveryCodeFormat $format
     */
    public function __construct(
        private readonly FactorStoreInterface $factors,
        private readonly RecoveryCodeStoreInterface $codes,
        private readonly RecoveryCodeGeneratorInterface $generator,
        private readonly RecoveryCodeHasher $hasher,
        private readonly RecoveryCodeFormat $format
    ) {
    }

    /**
     * Create the customer's recovery factor with a new set of codes
     *
     * @param int $customerId
     * @param \DateTimeImmutable $now
     * @return list<string> The codes as the customer is shown them
     */
    public function create(int $customerId, \DateTimeImmutable $now): array
    {
        $factor = $this->factors->add($customerId, RecoveryMethod::CODE, self::LABEL, $now);

        return $this->replaceCodes($factor);
    }

    /**
     * Replace the codes of a recovery factor; every earlier code stops working
     *
     * @param FactorInterface $factor
     * @return list<string> The codes as the customer is shown them
     */
    public function replaceCodes(FactorInterface $factor): array
    {
        $codes = [];
        while (count($codes) < self::SIZE) {
            $code = $this->generator->generate();
            if (!in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }
        $this->codes->replace(
            $factor->getFactorId(),
            array_map(fn (string $code): string => $this->hasher->hash($factor->getCustomerId(), $code), $codes)
        );

        return array_map(fn (string $code): string => $this->format->present($code), $codes);
    }
}
