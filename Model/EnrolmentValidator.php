<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\EnrolmentAdmissionInterface;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Checks an enrolment against the store's admissions, the method pool and the rules of a factor's name
 */
class EnrolmentValidator implements EnrolmentValidatorInterface
{
    private const MAX_LABEL_LENGTH = 128;

    /**
     * @param EnrolmentAdmissionInterface $admissions
     * @param SignInMethodPoolInterface $methods
     * @param CurrentWebsiteInterface $website
     */
    public function __construct(
        private readonly EnrolmentAdmissionInterface $admissions,
        private readonly SignInMethodPoolInterface $methods,
        private readonly CurrentWebsiteInterface $website
    ) {
    }

    /**
     * @inheritDoc
     */
    public function enrollableMethod(int $customerId, string $methodCode): SignInMethodInterface
    {
        $refusal = $this->admissions->refusal($customerId);
        if ($refusal !== null) {
            throw new SignInRefusedException($refusal);
        }
        try {
            $method = $this->methods->get($methodCode);
        } catch (NoSuchEntityException) {
            throw new SignInRefusedException(__('This sign-in method is not available.'));
        }
        $roles = $method->getRoles();
        if (!in_array(SignInRole::SignIn, $roles, true) && !in_array(SignInRole::Verification, $roles, true)) {
            throw new SignInRefusedException(__('This sign-in method is not available.'));
        }
        if (!$method->isEnabled($this->website->getId())) {
            throw new SignInRefusedException(__('This sign-in method is not available.'));
        }

        return $method;
    }

    /**
     * @inheritDoc
     */
    public function validLabel(string $label): string
    {
        $label = trim($label);
        if ($label === '') {
            throw new SignInRefusedException(__('Give the sign-in method a name.'));
        }
        if (mb_strlen($label) > self::MAX_LABEL_LENGTH) {
            throw new SignInRefusedException(
                __('The name of a sign-in method can be at most %1 characters long.', self::MAX_LABEL_LENGTH)
            );
        }

        return $label;
    }
}
