<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;

/**
 * Decides whether a factor may be added, before anything is written
 */
interface EnrolmentValidatorInterface
{
    /**
     * The method the customer may add a factor of now, on the current website
     *
     * The store's enrolment admissions are asked first; then the method must be installed, able to sign in or to
     * verify, and switched on for the website.
     *
     * @param int $customerId
     * @param string $methodCode
     * @return SignInMethodInterface
     * @throws SignInRefusedException With the admission's own phrase, or because the method is not available
     */
    public function enrollableMethod(int $customerId, string $methodCode): SignInMethodInterface;

    /**
     * The name a factor is listed under: what was typed without its surrounding spaces
     *
     * @param string $label
     * @return string
     * @throws SignInRefusedException When the name is empty or longer than 128 characters
     */
    public function validLabel(string $label): string;
}
