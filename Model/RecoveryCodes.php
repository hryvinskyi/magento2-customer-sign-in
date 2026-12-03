<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignIn\Model\Method\RecoveryMethod;
use Hryvinskyi\CustomerSignIn\Model\Notification\FactorChangeNotifierInterface;
use Hryvinskyi\CustomerSignIn\Model\Recovery\RecoveryCodeFormat;
use Hryvinskyi\CustomerSignIn\Model\Recovery\RecoveryCodeHasher;
use Hryvinskyi\CustomerSignIn\Model\Recovery\RecoveryCodeStoreInterface;
use Hryvinskyi\CustomerSignIn\Model\Recovery\RecoverySet;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\RecoveryCodesInterface;

/**
 * A customer's recovery codes, kept only as keyed hashes
 *
 * A code is used by one conditional update of its row, so two requests racing with the same code cannot both use
 * it.
 */
class RecoveryCodes implements RecoveryCodesInterface
{
    /**
     * @param CustomerFactorsInterface $factors
     * @param RecoverySet $recoverySet
     * @param RecoveryCodeStoreInterface $codes
     * @param RecoveryCodeHasher $hasher
     * @param RecoveryCodeFormat $format
     * @param TransactionInterface $transaction
     * @param FactorChangeNotifierInterface $notifier
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly CustomerFactorsInterface $factors,
        private readonly RecoverySet $recoverySet,
        private readonly RecoveryCodeStoreInterface $codes,
        private readonly RecoveryCodeHasher $hasher,
        private readonly RecoveryCodeFormat $format,
        private readonly TransactionInterface $transaction,
        private readonly FactorChangeNotifierInterface $notifier,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function regenerate(int $customerId): array
    {
        if (!$this->factors->requiresVerification($customerId)) {
            throw new SignInRefusedException(
                __('Recovery codes are for a second sign-in step, and your account has none.')
            );
        }

        /** @var list<string> $codes */
        $codes = $this->transaction->run(function () use ($customerId): array {
            foreach ($this->factors->listFor($customerId) as $factor) {
                if ($factor->getMethodCode() === RecoveryMethod::CODE) {
                    return $this->recoverySet->replaceCodes($factor);
                }
            }

            return $this->recoverySet->create($customerId, $this->clock->now());
        });

        return $codes;
    }

    /**
     * @inheritDoc
     */
    public function remaining(int $customerId): int
    {
        return count($this->codes->unused($customerId));
    }

    /**
     * @inheritDoc
     */
    public function consume(int $customerId, string $code): bool
    {
        $normalised = $this->format->normalise($code);
        if (!$this->format->isWellFormed($normalised)) {
            return false;
        }
        foreach ($this->codes->unused($customerId) as $codeId => $hash) {
            if (!$this->hasher->matches($customerId, $normalised, $hash)) {
                continue;
            }
            if (!$this->codes->markUsed($codeId, $this->clock->now())) {
                return false;
            }
            $this->notifier->recoveryCodeUsed($customerId);

            return true;
        }

        return false;
    }
}
