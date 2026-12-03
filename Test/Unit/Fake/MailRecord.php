<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Fake;

/**
 * The variables of the message being built, and the administrator flag of each message sent
 */
class MailRecord
{
    /**
     * @var array<mixed>
     */
    public array $variables = [];

    /**
     * @var list<string>
     */
    public array $flags = [];
}
