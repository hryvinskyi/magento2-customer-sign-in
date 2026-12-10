<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDetailsProviderInterface;
use Psr\Log\LoggerInterface;

/**
 * Everything the store's method packages say about a factor, merged in the order the providers are contributed
 *
 * A provider that throws is logged and left out: the details serve the people told about a change, and the change
 * goes on without them.
 */
class FactorDetails implements FactorDetailsProviderInterface
{
    /**
     * @param LoggerInterface $logger
     * @param array $providers
     * @phpstan-param array<string, FactorDetailsProviderInterface> $providers
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $providers = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function detailsOf(FactorInterface $factor): array
    {
        $details = [];
        foreach ($this->providers as $name => $provider) {
            try {
                $details += $provider->detailsOf($factor);
            } catch (\Throwable $exception) {
                $this->logger->error('A factor-details provider failed.', [
                    'provider' => $name,
                    'exception' => $exception,
                ]);
            }
        }

        return $details;
    }
}
