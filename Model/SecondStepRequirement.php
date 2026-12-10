<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepRequirementInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Reads a website's second-step requirement from its settings, the customer's group from the customer's record, and
 * whether a second step is set up from the customer's factors
 *
 * The checks run cheapest first, so a website whose requirement is off, or that chose no group, reads no customer
 * record and no factor. The group is read from the record on every check, so a group the administrator changes
 * counts from the next check on.
 */
class SecondStepRequirement implements SecondStepRequirementInterface
{
    /**
     * @param SecondStepRequirementSettingsInterface $settings
     * @param SignInMethodPoolInterface $methods
     * @param CustomerFactorsInterface $factors
     * @param CustomerRepositoryInterface $customers
     */
    public function __construct(
        private readonly SecondStepRequirementSettingsInterface $settings,
        private readonly SignInMethodPoolInterface $methods,
        private readonly CustomerFactorsInterface $factors,
        private readonly CustomerRepositoryInterface $customers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function covers(int $customerId, int $websiteId): bool
    {
        if (!$this->settings->secondStepRequired($websiteId)) {
            return false;
        }
        $all = $this->settings->coversAllGroups($websiteId);
        $groups = $all ? [] : $this->settings->secondStepGroups($websiteId);
        if (!$all && $groups === []) {
            return false;
        }
        if (!$this->canBeMet($websiteId)) {
            return false;
        }
        $group = $this->groupOf($customerId);

        return $group !== null && ($all || in_array($group, $groups, true));
    }

    /**
     * @inheritDoc
     */
    public function isOwedBy(int $customerId, int $websiteId): bool
    {
        return $this->covers($customerId, $websiteId) && !$this->factors->requiresVerification($customerId);
    }

    /**
     * Whether a method with the Enforcement role is switched on for the website, so a customer can set one up
     *
     * @param int $websiteId
     * @return bool
     */
    private function canBeMet(int $websiteId): bool
    {
        foreach ($this->methods->all() as $method) {
            if (in_array(SignInRole::Enforcement, $method->getRoles(), true) && $method->isEnabled($websiteId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The group on the customer's record, or null when no customer has the id
     *
     * @param int $customerId
     * @return int|null
     */
    private function groupOf(int $customerId): ?int
    {
        try {
            $group = $this->customers->getById($customerId)->getGroupId();
        } catch (NoSuchEntityException) {
            return null;
        }

        return $group === null ? null : (int) $group;
    }
}
