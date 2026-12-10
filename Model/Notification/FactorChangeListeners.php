<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Notification;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorChangeListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Psr\Log\LoggerInterface;

/**
 * Tells every factor-change listener a store contributes, in the order they are contributed
 *
 * A listener that throws is logged and the next one is told all the same: the change is written already, and one
 * listener's failure must not keep the others from hearing about it.
 */
class FactorChangeListeners implements FactorChangeListenerInterface
{
    /**
     * @param LoggerInterface $logger
     * @param array $listeners
     * @phpstan-param array<string, FactorChangeListenerInterface> $listeners
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $listeners = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function added(FactorInterface $factor, array $details): void
    {
        $this->tell(static fn (FactorChangeListenerInterface $listener) => $listener->added($factor, $details));
    }

    /**
     * @inheritDoc
     */
    public function removed(FactorInterface $factor, RemovalActor $actor, array $details): void
    {
        $this->tell(
            static fn (FactorChangeListenerInterface $listener) => $listener->removed($factor, $actor, $details)
        );
    }

    /**
     * @inheritDoc
     */
    public function recoveryCodeUsed(int $customerId): void
    {
        $this->tell(static fn (FactorChangeListenerInterface $listener) => $listener->recoveryCodeUsed($customerId));
    }

    /**
     * Tell every listener, logging the ones that fail
     *
     * @param \Closure $call
     * @phpstan-param \Closure(FactorChangeListenerInterface): void $call
     * @return void
     */
    private function tell(\Closure $call): void
    {
        foreach ($this->listeners as $name => $listener) {
            try {
                $call($listener);
            } catch (\Throwable $exception) {
                $this->logger->error('A factor-change listener failed.', [
                    'listener' => $name,
                    'exception' => $exception,
                ]);
            }
        }
    }
}
