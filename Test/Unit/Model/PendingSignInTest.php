<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\PendingSignIn;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A pending sign-in lives for its lifetime and not a second longer
 */
class PendingSignInTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function moments(): array
    {
        return [
            'one second before the lifetime ends' => ['2026-12-02 10:09:59', false],
            'the moment the lifetime ends' => ['2026-12-02 10:10:00', true],
        ];
    }

    #[DataProvider('moments')]
    public function testItExpiresWhenItsLifetimeEnds(string $now, bool $expired): void
    {
        $utc = new \DateTimeZone('UTC');
        $pending = new PendingSignIn(1, 7, 1, 'password', new \DateTimeImmutable('2026-12-02 10:00:00', $utc), 0, 5);

        self::assertSame($expired, $pending->isExpiredAt(new \DateTimeImmutable($now, $utc), 600));
    }
}
