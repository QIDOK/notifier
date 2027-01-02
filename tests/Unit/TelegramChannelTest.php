<?php

declare(strict_types=1);

namespace Notifier\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Notifier\Channel\ChannelException;
use Notifier\Channel\TelegramChannel;
use Notifier\Channel;
use Notifier\Notification;
use PHPUnit\Framework\TestCase;

final class TelegramChannelTest extends TestCase
{
    public function test_sends_message_to_bot_api(): void
    {
        $mock = new MockHandler([new Response(200, [], '{"ok":true}')]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $channel = new TelegramChannel($client, 'token');

        $channel->send($this->notification());

        $request = $mock->getLastRequest();
        self::assertNotNull($request);
        self::assertStringContainsString('bottoken', (string) $request->getUri());

        $body = json_decode((string) $request->getBody(), true);
        self::assertSame('12345', $body['chat_id']);
    }

    public function test_rate_limit_is_transient(): void
    {
        $mock = new MockHandler([new Response(429)]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $channel = new TelegramChannel($client, 'token');

        try {
            $channel->send($this->notification());
            self::fail('should have thrown');
        } catch (ChannelException $e) {
            self::assertTrue($e->transient);
        }
    }

    public function test_bad_request_is_permanent(): void
    {
        $mock = new MockHandler([new Response(400, [], '{"ok":false}')]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        $channel = new TelegramChannel($client, 'token');

        try {
            $channel->send($this->notification());
            self::fail('should have thrown');
        } catch (ChannelException $e) {
            self::assertFalse($e->transient);
        }
    }

    private function notification(): Notification
    {
        return new Notification(
            id: 'n-1',
            channel: Channel::Telegram,
            recipient: '12345',
            subject: 'Payment received',
            payload: ['body' => '1499.99 RUB'],
        );
    }
}
