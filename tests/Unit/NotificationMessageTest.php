<?php

declare(strict_types=1);

namespace Notifier\Tests\Unit;

use InvalidArgumentException;
use Notifier\Channel;
use Notifier\Kafka\NotificationMessage;
use Notifier\Priority;
use PHPUnit\Framework\TestCase;

final class NotificationMessageTest extends TestCase
{
    public function test_roundtrip_preserves_everything(): void
    {
        $message = new NotificationMessage(
            id: 'n-1',
            channel: Channel::Email,
            recipient: 'user@example.com',
            subject: 'Payment received',
            payload: ['amount' => '1499.99', 'currency' => 'RUB'],
            priority: Priority::High,
            attempt: 2,
        );

        $decoded = NotificationMessage::decode($message->encode());

        self::assertSame('n-1', $decoded->id);
        self::assertSame(Channel::Email, $decoded->channel);
        self::assertSame('user@example.com', $decoded->recipient);
        self::assertSame(['amount' => '1499.99', 'currency' => 'RUB'], $decoded->payload);
        self::assertSame(Priority::High, $decoded->priority);
        self::assertSame(2, $decoded->attempt);
    }

    public function test_decode_rejects_garbage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        NotificationMessage::decode('not json at all');
    }

    public function test_decode_rejects_missing_fields(): void
    {
        $this->expectException(InvalidArgumentException::class);

        NotificationMessage::decode('{"id": "n-1"}');
    }

    public function test_unknown_priority_falls_back_to_normal(): void
    {
        $decoded = NotificationMessage::decode(
            '{"id":"n-1","channel":"email","recipient":"a@b.c","subject":"s","priority":"urgent"}',
        );

        self::assertSame(Priority::Normal, $decoded->priority);
    }
}
