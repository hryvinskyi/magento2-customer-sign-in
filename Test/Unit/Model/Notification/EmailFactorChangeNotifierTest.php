<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Unit\Model\Notification;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\CustomerSignIn\Model\Data\Factor;
use Hryvinskyi\CustomerSignIn\Model\Notification\EmailFactorChangeNotifier;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\MailRecord;
use Hryvinskyi\CustomerSignIn\Test\Unit\Fake\SettingsFake;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Magento\Customer\Api\CustomerNameGenerationInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Mail\TransportInterface;
use Magento\Framework\Translate\Inline\StateInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * The notice of a removed sign-in method: the customer is told when they or a store administrator removed it, with
 * the administrator named as the one who did, and told nothing when a data-erasure run removed it
 */
class EmailFactorChangeNotifierTest extends TestCase
{
    /**
     * @param RemovalActor $actor
     * @param list<string> $sent The administrator flag of each message sent
     * @return void
     */
    #[DataProvider('removals')]
    public function testARemovalIsToldToTheCustomerUnlessAnErasureMadeIt(RemovalActor $actor, array $sent): void
    {
        $mail = new MailRecord();
        $notifier = $this->notifier($mail);

        $notifier->removed(
            new Factor(3, 7, 'app', 'My phone', new \DateTimeImmutable('2026-01-02 03:04:05')),
            $actor,
            []
        );

        self::assertSame($sent, $mail->flags);
    }

    /**
     * One row for each actor of a removal
     *
     * @return array<string, array{RemovalActor, list<string>}>
     */
    public static function removals(): array
    {
        return [
            'the customer: told, not as an administrator removal' => [RemovalActor::Customer, ['']],
            'a store administrator: told, as an administrator removal' => [RemovalActor::Admin, ['1']],
            'an erasure run: not told' => [RemovalActor::Erasure, []],
        ];
    }

    /**
     * A notifier whose every sent message adds its administrator flag to the record's flags
     *
     * @param MailRecord $mail
     * @return EmailFactorChangeNotifier
     */
    private function notifier(MailRecord $mail): EmailFactorChangeNotifier
    {
        $transport = $this->createStub(TransportInterface::class);
        $transport->method('sendMessage')->willReturnCallback(
            static function () use ($mail): void {
                $flag = $mail->variables['removed_by_admin'] ?? null;
                $mail->flags[] = is_string($flag) ? $flag : '(none)';
            }
        );
        $builder = $this->createStub(TransportBuilder::class);
        foreach (['setTemplateIdentifier', 'setTemplateOptions', 'setFromByScope', 'addTo'] as $method) {
            $builder->method($method)->willReturnSelf();
        }
        $builder->method('setTemplateVars')->willReturnCallback(
            static function (array $given) use ($mail, $builder): TransportBuilder {
                $mail->variables = $given;

                return $builder;
            }
        );
        $builder->method('getTransport')->willReturn($transport);

        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getStoreId')->willReturn(1);
        $customer->method('getEmail')->willReturn('jane@example.com');
        $customers = $this->createStub(CustomerRepositoryInterface::class);
        $customers->method('getById')->willReturn($customer);
        $names = $this->createStub(CustomerNameGenerationInterface::class);
        $names->method('getCustomerName')->willReturn('Jane Doe');
        $method = $this->createStub(SignInMethodInterface::class);
        $method->method('getLabel')->willReturn('Authenticator app');
        $methods = $this->createStub(SignInMethodPoolInterface::class);
        $methods->method('get')->willReturn($method);
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-01-02 03:04:05'));
        $clocks = $this->createStub(StoreClocksInterface::class);
        $clocks->method('forStore')->willReturn($clock);

        return new EmailFactorChangeNotifier(
            $builder,
            $this->createStub(StateInterface::class),
            $customers,
            $names,
            $methods,
            new SettingsFake(),
            $clocks,
            $this->createStub(LoggerInterface::class)
        );
    }
}
