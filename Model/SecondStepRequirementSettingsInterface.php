<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

/**
 * A website's second-step requirement, as its settings hold it
 */
interface SecondStepRequirementSettingsInterface
{
    /**
     * Whether the website requires a second sign-in step from the customers of the chosen groups
     *
     * @param int $websiteId
     * @return bool
     */
    public function secondStepRequired(int $websiteId): bool;

    /**
     * The customer groups the website requires a second sign-in step from
     *
     * @param int $websiteId
     * @return list<int> Group ids; a stored entry that is not a whole number of zero or more is left out
     */
    public function secondStepGroups(int $websiteId): array;

    /**
     * Whether the website's requirement covers every customer group, groups created later included
     *
     * When it does, the chosen groups are not read.
     *
     * @param int $websiteId
     * @return bool
     */
    public function coversAllGroups(int $websiteId): bool;
}
