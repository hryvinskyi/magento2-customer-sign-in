<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Plugin\Integration;

use Hryvinskyi\CustomerSignIn\Model\CustomerAccountScopeInterface;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistryInterface;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordSignInGuardInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SecondStepSetUpRequiredException;
use Hryvinskyi\CustomerSignInApi\Api\Exception\VerificationRequiredException;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepRequirementInterface;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Integration\Api\UserTokenIssuerInterface;

/**
 * Refuses a customer access token issued on the strength of a password alone when the customer's sign-ins need a
 * second step, or when the store requires a second step from the customer and they have not set one up
 *
 * The web API has no second step and no way to set one up, so neither customer gets a token by password. The
 * requirement is read for the website the customer's account belongs to, not the website of the request: an account
 * shared by every website cannot get round it through a website whose requirement is off. A token issued without a
 * password check in the request, such as one an administrator issues for the customer, or to any other kind of user,
 * is left alone.
 */
class RefuseTokenWithoutSecondStep
{
    /**
     * @param PasswordSignInGuardInterface $guard
     * @param PasswordCheckRegistryInterface $checks
     * @param SecondStepRequirementInterface $requirement
     * @param CustomerAccountScopeInterface $accounts
     */
    public function __construct(
        private readonly PasswordSignInGuardInterface $guard,
        private readonly PasswordCheckRegistryInterface $checks,
        private readonly SecondStepRequirementInterface $requirement,
        private readonly CustomerAccountScopeInterface $accounts
    ) {
    }

    /**
     * Refuse the token before it is issued
     *
     * @param UserTokenIssuerInterface $subject The plugin's subject, which the refusal does not need
     * @param UserContextInterface $userContext
     * @return null
     * @throws VerificationRequiredException
     * @throws SecondStepSetUpRequiredException
     * @throws NoSuchEntityException When the customer whose password was checked has no account
     */
    public function beforeCreate(UserTokenIssuerInterface $subject, UserContextInterface $userContext)
    {
        if ($userContext->getUserType() !== UserContextInterface::USER_TYPE_CUSTOMER) {
            return null;
        }
        $customerId = (int) $userContext->getUserId();
        if ($this->guard->isSecondStepDue($customerId)) {
            throw new VerificationRequiredException();
        }
        if ($this->checks->wasChecked($customerId)
            && $this->requirement->isOwedBy($customerId, $this->accounts->getWebsiteId($customerId))
        ) {
            throw new SecondStepSetUpRequiredException();
        }

        return null;
    }
}
