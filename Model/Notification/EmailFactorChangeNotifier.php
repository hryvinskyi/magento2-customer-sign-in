<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Model\Notification;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\CustomerSignIn\Model\FactorChangeNotificationSettingsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorChangeListenerInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Magento\Customer\Api\CustomerNameGenerationInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Psr\Log\LoggerInterface;

/**
 * E-mails the customer, in the store view they belong to, when their sign-in methods change
 *
 * The e-mail names the method and the factor and says when the change happened; it never holds a code or a secret.
 * Nothing is sent when notifications are off for the customer's store view, nor for a removal a data-erasure run
 * made: that run answers to the person for it. A message that cannot be sent is logged and dropped: the change it
 * reports stands. The factor's details are for the store's staff and are not shown to the customer.
 */
class EmailFactorChangeNotifier implements FactorChangeListenerInterface
{
    private const DATE_FORMAT = 'Y-m-d H:i';

    /**
     * @param TransportBuilder $transportBuilder
     * @param StateInterface $inlineTranslation
     * @param CustomerRepositoryInterface $customers
     * @param CustomerNameGenerationInterface $customerNames
     * @param SignInMethodPoolInterface $methods
     * @param FactorChangeNotificationSettingsInterface $settings
     * @param StoreClocksInterface $clocks
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly TransportBuilder $transportBuilder,
        private readonly StateInterface $inlineTranslation,
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerNameGenerationInterface $customerNames,
        private readonly SignInMethodPoolInterface $methods,
        private readonly FactorChangeNotificationSettingsInterface $settings,
        private readonly StoreClocksInterface $clocks,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function added(FactorInterface $factor, array $details): void
    {
        $this->send(FactorChangeNotificationSettingsInterface::NOTIFICATION_FACTOR_ADDED, $factor->getCustomerId(), [
            'method_label' => $this->methodLabel($factor),
            'factor_label' => $factor->getLabel(),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function removed(FactorInterface $factor, RemovalActor $actor, array $details): void
    {
        if ($actor === RemovalActor::Erasure) {
            return;
        }
        $this->send(FactorChangeNotificationSettingsInterface::NOTIFICATION_FACTOR_REMOVED, $factor->getCustomerId(), [
            'method_label' => $this->methodLabel($factor),
            'factor_label' => $factor->getLabel(),
            'removed_by_admin' => $actor === RemovalActor::Admin ? '1' : '',
        ]);
    }

    /**
     * @inheritDoc
     */
    public function recoveryCodeUsed(int $customerId): void
    {
        $this->send(FactorChangeNotificationSettingsInterface::NOTIFICATION_RECOVERY_CODE_USED, $customerId, []);
    }

    /**
     * Send one notification to a customer
     *
     * @param string $notification
     * @param int $customerId
     * @param array $variables
     * @phpstan-param array<string, string> $variables
     * @return void
     */
    private function send(string $notification, int $customerId, array $variables): void
    {
        try {
            $customer = $this->customers->getById($customerId);
        } catch (\Exception $exception) {
            $this->logger->warning('A sign-in notice was not sent: the customer could not be read.', [
                'notification' => $notification,
                'exception' => $exception,
            ]);

            return;
        }
        $storeId = (int) $customer->getStoreId();
        if (!$this->settings->notificationsEnabled($storeId)) {
            return;
        }

        $name = $this->customerNames->getCustomerName($customer);
        $this->inlineTranslation->suspend();
        try {
            // The recipient is added last, right before the builder resets itself, so a message that fails while
            // it is built leaves no recipient behind for the next one.
            $this->transportBuilder
                ->setTemplateIdentifier($this->settings->notificationTemplate($notification, $storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars($variables + [
                    'customer_name' => $name,
                    'changed_at' => $this->clocks->forStore($storeId)->now()->format(self::DATE_FORMAT),
                ])
                ->setFromByScope($this->settings->senderIdentity($storeId), $storeId)
                ->addTo((string) $customer->getEmail(), $name)
                ->getTransport()
                ->sendMessage();
        } catch (\Throwable $exception) {
            $this->logger->error('A sign-in notice could not be sent.', [
                'notification' => $notification,
                'exception' => $exception,
            ]);
        } finally {
            $this->inlineTranslation->resume();
        }
    }

    /**
     * The name of the factor's method, or the factor's own name when no installed module contributes the method
     *
     * @param FactorInterface $factor
     * @return string
     */
    private function methodLabel(FactorInterface $factor): string
    {
        try {
            return $this->methods->get($factor->getMethodCode())->getLabel();
        } catch (NoSuchEntityException) {
            return $factor->getLabel();
        }
    }
}
