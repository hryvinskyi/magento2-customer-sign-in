<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Every sign-in method the installed modules contribute, keyed by code
 *
 * The pool is filled by the `methods` argument in the global di.xml of each contributing module. A contribution that
 * is not a sign-in method, or whose key differs from its method's code, is refused when the pool is built: it would
 * otherwise be found under one code and stored under another.
 */
class MethodPool implements SignInMethodPoolInterface
{
    /**
     * @var array<string, SignInMethodInterface>
     */
    private array $methods = [];

    /**
     * @param array<mixed> $methods Sign-in methods keyed by their code
     * @throws \InvalidArgumentException When a contribution cannot be trusted
     */
    public function __construct(array $methods = [])
    {
        foreach ($methods as $key => $method) {
            if (!$method instanceof SignInMethodInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'The sign-in method contributed as "%s" does not implement %s.',
                    (string) $key,
                    SignInMethodInterface::class
                ));
            }
            if ((string) $key !== $method->getCode()) {
                throw new \InvalidArgumentException(sprintf(
                    'The sign-in method contributed as "%s" has the code "%s"; the key must be its code.',
                    (string) $key,
                    $method->getCode()
                ));
            }
            $this->methods[$method->getCode()] = $method;
        }
    }

    /**
     * @inheritDoc
     */
    public function get(string $code): SignInMethodInterface
    {
        $method = $this->methods[$code] ?? null;
        if ($method === null) {
            throw new NoSuchEntityException(__('No sign-in method "%1" is installed.', $code));
        }

        return $method;
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        return $this->methods;
    }
}
