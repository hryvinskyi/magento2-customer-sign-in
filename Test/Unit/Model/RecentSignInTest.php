<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\RecentSignIn;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\ClockFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\CurrentWebsiteFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SettingsFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SignedInCustomerFake;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SignInStampFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A session is recent while the signed-in customer's proven sign-in is no older than the window, the window's last
 * second included
 */
class RecentSignInTest extends TestCase
{
    private const CUSTOMER = 7;
    private const WINDOW_SECONDS = 900;

    /**
     * @return array<string, array{int|null, int, bool}>
     */
    public static function stamps(): array
    {
        return [
            // stamped for, seconds ago, recent
            'opened exactly the window ago' => [self::CUSTOMER, self::WINDOW_SECONDS, true],
            'opened one second more than the window ago' => [self::CUSTOMER, self::WINDOW_SECONDS + 1, false],
            'no stamp' => [null, 0, false],
            'stamp of another customer' => [self::CUSTOMER + 1, 0, false],
        ];
    }

    #[DataProvider('stamps')]
    public function testASessionIsRecentOnlyForTheStampedCustomerWithinTheWindow(
        ?int $stampedFor,
        int $secondsAgo,
        bool $recent
    ): void {
        $clock = new ClockFake(new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')));
        $stamp = new SignInStampFake();
        if ($stampedFor !== null) {
            $stamp->record($stampedFor, $clock->now()->modify(sprintf('-%d seconds', $secondsAgo)));
        }
        $settings = new SettingsFake();
        $settings->recentSignInWindowSeconds = self::WINDOW_SECONDS;

        $recentSignIn = new RecentSignIn(
            $stamp,
            new SignedInCustomerFake(self::CUSTOMER),
            $settings,
            new CurrentWebsiteFake(),
            $clock
        );

        self::assertSame($recent, $recentSignIn->isRecent());
    }
}
