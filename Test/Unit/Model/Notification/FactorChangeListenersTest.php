<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model\Notification;

use Hryvinskyi\CustomerSignIn\Model\Notification\FactorChangeListeners;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorChangeListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

/**
 * A listener that fails keeps no other listener from hearing about a change, and its failure is logged
 */
class FactorChangeListenersTest extends TestCase
{
    public function testAListenerThatThrowsIsLoggedAndTheNextOneIsToldAllTheSame(): void
    {
        $failing = $this->listener(throws: true);
        $after = $this->listener(throws: false);
        $logged = new class extends AbstractLogger {
            /** @var list<string> */
            public array $lines = [];

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $listener = $context['listener'] ?? '';
                $this->lines[] = $message . ' ' . (is_string($listener) ? $listener : '');
            }
        };

        (new FactorChangeListeners($logged, ['failing' => $failing, 'after' => $after]))->recoveryCodeUsed(7);

        self::assertSame([7], $after->told);
        self::assertSame(['A factor-change listener failed. failing'], $logged->lines);
    }

    /**
     * A listener that records the customers it is told about a used recovery code
     *
     * @param bool $throws
     * @return FactorChangeListenerInterface&object{told: list<int>}
     */
    private function listener(bool $throws): FactorChangeListenerInterface
    {
        return new class ($throws) implements FactorChangeListenerInterface {
            /** @var list<int> */
            public array $told = [];

            public function __construct(private readonly bool $throws)
            {
            }

            public function added(FactorInterface $factor, array $details): void
            {
            }

            public function removed(FactorInterface $factor, RemovalActor $actor, array $details): void
            {
            }

            public function recoveryCodeUsed(int $customerId): void
            {
                if ($this->throws) {
                    throw new \RuntimeException('The listener is down.');
                }
                $this->told[] = $customerId;
            }
        };
    }
}
