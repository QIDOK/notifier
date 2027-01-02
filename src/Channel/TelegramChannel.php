<?php

declare(strict_types=1);

namespace Notifier\Channel;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Notifier\Channel;
use Notifier\Notification;

/**
 * Telegram bot api channel. Recipient is a chat id - resolving user
 * logins to chat ids is upstream's problem, bots cannot initiate
 * conversations by username anyway.
 */
final class TelegramChannel implements ChannelInterface
{
    public function __construct(
        private readonly ClientInterface $http,
        private readonly string $botToken,
    ) {
    }

    public function send(Notification $notification): void
    {
        try {
            $response = $this->http->request('POST', "https://api.telegram.org/bot{$this->botToken}/sendMessage", [
                'json' => [
                    'chat_id' => $notification->recipient,
                    'text' => $this->formatText($notification),
                ],
                'timeout' => 10,
                // guzzle throws on 4xx/5xx by default, which would bypass
                // the status classification below - we want the response
                'http_errors' => false,
            ]);
        } catch (GuzzleException $e) {
            throw ChannelException::transient('Telegram api unreachable: '.$e->getMessage());
        }

        $status = $response->getStatusCode();

        if ($status === 429) {
            // rate limited despite the local bucket - transient by definition
            throw ChannelException::transient('Telegram rate limited us');
        }

        if ($status >= 500) {
            throw ChannelException::transient("Telegram api {$status}");
        }

        if ($status >= 400) {
            throw ChannelException::permanent("Telegram api {$status}, bad recipient or payload");
        }
    }

    public function supports(Notification $notification): bool
    {
        return $notification->channel === Channel::Telegram;
    }

    private function formatText(Notification $notification): string
    {
        $body = $notification->payload['body'] ?? '';

        if ($body === '') {
            return $notification->subject;
        }

        return $notification->subject."\n\n".$body;
    }
}
