<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;

/**
 * Why the session's lookup found no pending sign-in that can still be finished
 */
enum PendingSignInAbsence
{
    /**
     * The session holds no pending sign-in: none was started, or it was finished, discarded or replaced
     */
    case None;

    /**
     * The session's pending sign-in outlived its lifetime and has not been closed yet
     */
    case Expired;

    /**
     * The session's pending sign-in was closed once every entry it allows was used, and the session still holds it
     */
    case UsedUp;

    /**
     * The refusal a second step meets for this absence
     *
     * @return RefusalReason
     */
    public function refusalReason(): RefusalReason
    {
        return match ($this) {
            self::None => RefusalReason::NoPending,
            self::Expired => RefusalReason::Expired,
            self::UsedUp => RefusalReason::AttemptsExhausted,
        };
    }
}
