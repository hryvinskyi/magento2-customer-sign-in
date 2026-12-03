<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Api;

/**
 * The admin permissions of the customer sign-in suite
 *
 * This module declares these resources in its acl.xml; the admin screens name a permission through these constants,
 * so each id is written once beside its declaration.
 *
 * @api
 */
interface AclResourcesInterface
{
    /**
     * Change the customer sign-in configuration ("Customer Sign-in Methods")
     */
    public const CONFIG = 'Hryvinskyi_CustomerSignIn::config';

    /**
     * Remove a customer's sign-in methods ("Manage customer sign-in methods")
     */
    public const MANAGE_FACTORS = 'Hryvinskyi_CustomerSignIn::manage_factors';
}
