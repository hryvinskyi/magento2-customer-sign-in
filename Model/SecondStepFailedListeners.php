<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\SecondStepFailedListenerInterface;
use Psr\Log\LoggerInterface;

/**
 * Tells every listener a store contributes, in order, that a second-step entry did not pass its check
 *
 * A listener that throws is logged and the next one is told all the same: the refusal is decided already.
 */
class SecondStepFailedListeners implements SecondStepFailedListenerInterface
{
    /**
     * @param LoggerInterface $logger
     * @param array $listeners
     * @phpstan-param array<string, SecondStepFailedListenerInterface> $listeners
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $listeners = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function failed(int $customerId, int $websiteId): void
    {
        foreach ($this->listeners as $name => $listener) {
            try {
                $listener->failed($customerId, $websiteId);
            } catch (\Throwable $exception) {
                $this->logger->error('A second-step failure listener failed.', [
                    'listener' => $name,
                    'exception' => $exception,
                ]);
            }
        }
    }
}
