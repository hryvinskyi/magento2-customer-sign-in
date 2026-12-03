<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Fixture;

use Magento\Framework\Mail\EmailMessage;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Mail\Template\TransportBuilderMock;
use Symfony\Component\Mime\Part\AbstractMultipartPart;
use Symfony\Component\Mime\Part\AbstractPart;
use Symfony\Component\Mime\Part\TextPart;

/**
 * Every e-mail the test application sends through its shared test mail builder while a capture runs
 */
class SentMails
{
    /**
     * @var list<EmailMessage>
     */
    public array $messages = [];

    /**
     * @param TransportBuilderMock $builder
     */
    private function __construct(private readonly TransportBuilderMock $builder)
    {
    }

    /**
     * Start capturing, with nothing captured so far
     *
     * @return self
     */
    public static function capture(): self
    {
        $builder = Bootstrap::getObjectManager()->get(TransportBuilderMock::class);
        if (!$builder instanceof TransportBuilderMock) {
            throw new \LogicException('The test application has no test mail builder.');
        }
        $builder->clean();
        $capture = new self($builder);
        $builder->setOnMessageSentCallback(static function (mixed $message) use ($capture): void {
            if ($message instanceof EmailMessage) {
                $capture->messages[] = $message;
            }
        });

        return $capture;
    }

    /**
     * Stop capturing
     *
     * @return void
     */
    public function stop(): void
    {
        $this->builder->clean();
    }

    /**
     * Forget what was captured so far, and go on capturing
     *
     * @return void
     */
    public function forget(): void
    {
        $this->messages = [];
    }

    /**
     * The recipients of a message
     *
     * @param EmailMessage $message
     * @return list<string>
     */
    public static function recipients(EmailMessage $message): array
    {
        $recipients = [];
        foreach ($message->getTo() as $address) {
            $recipients[] = (string) $address->getEmail();
        }

        return $recipients;
    }

    /**
     * What a reader sees of a message: its subject line and its body, as written before any transfer encoding
     *
     * @param EmailMessage $message
     * @return string
     */
    public static function text(EmailMessage $message): string
    {
        return (string) $message->getSubject() . "\n" . self::partText($message->getSymfonyMessage()->getBody());
    }

    /**
     * @param AbstractPart|null $part
     * @return string
     */
    private static function partText(?AbstractPart $part): string
    {
        if ($part instanceof TextPart) {
            return $part->getBody();
        }
        if ($part instanceof AbstractMultipartPart) {
            return implode("\n", array_map(self::partText(...), $part->getParts()));
        }

        return '';
    }
}
