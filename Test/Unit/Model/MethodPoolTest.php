<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model;

use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\MethodFake;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A contribution to the method pool that the pool cannot trust fails loudly when the pool is built
 */
class MethodPoolTest extends TestCase
{
    /**
     * @return array<string, array{array<mixed>}>
     */
    public static function brokenContributions(): array
    {
        return [
            'key differs from the method code' => [['email' => new MethodFake('mail', [SignInRole::SignIn])]],
            'item is not a sign-in method' => [['email' => new \stdClass()]],
        ];
    }

    /**
     * @param array<mixed> $methods
     */
    #[DataProvider('brokenContributions')]
    public function testABrokenContributionIsRefused(array $methods): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MethodPool($methods);
    }
}
