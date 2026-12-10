<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\SignInPassedListenerInterface;
use Psr\Log\LoggerInterface;

/**
 * Tells every listener a store contributes, in order, that the suite opened a session
 *
 * A listener that throws is logged and the next one is told all the same: the sign-in is decided already.
 */
class SignInPassedListeners implements SignInPassedListenerInterface
{
    /**
     * @param LoggerInterface $logger
     * @param array $listeners
     * @phpstan-param array<string, SignInPassedListenerInterface> $listeners
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $listeners = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function passed(int $customerId, int $websiteId): void
    {
        foreach ($this->listeners as $name => $listener) {
            try {
                $listener->passed($customerId, $websiteId);
            } catch (\Throwable $exception) {
                $this->logger->error('A sign-in listener failed.', [
                    'listener' => $name,
                    'exception' => $exception,
                ]);
            }
        }
    }
}
