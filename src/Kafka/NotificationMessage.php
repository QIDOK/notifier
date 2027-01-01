<?php

declare(strict_types=1);

namespace Notifier\Kafka;

use InvalidArgumentException;
use Notifier\Channel;
use Notifier\Notification;
use Notifier\Priority;

/**
 * The wire format: what a notification event looks like inside kafka.
 * json because schemas are overkill for one producer and one consumer
 * in the same small ecosystem - the validation here is the contract.
 */
final readonly class NotificationMessage
{
    /**
     * @param array<string, string> $payload
     */
    public function __construct(
        public string $id,
        public Channel $channel,
        public string $recipient,
        public string $subject,
        public array $payload,
        public Priority $priority,
        public int $attempt,
    ) {
    }

    public static function fromNotification(Notification $notification, int $attempt = 0): self
    {
        return new self(
            id: $notification->id,
            channel: $notification->channel,
            recipient: $notification->recipient,
            subject: $notification->subject,
            payload: $notification->payload,
            priority: $notification->priority,
            attempt: $attempt,
        );
    }

    public function toNotification(): Notification
    {
        return new Notification(
            id: $this->id,
            channel: $this->channel,
            recipient: $this->recipient,
            subject: $this->subject,
            payload: $this->payload,
            priority: $this->priority,
        );
    }

    public function encode(): string
    {
        return (string) json_encode([
            'id' => $this->id,
            'channel' => $this->channel->value,
            'recipient' => $this->recipient,
            'subject' => $this->subject,
            'payload' => $this->payload,
            'priority' => $this->priority->value,
            'attempt' => $this->attempt,
        ]);
    }

    public static function decode(string $json): self
    {
        $data = json_decode($json, true);

        if (! is_array($data)) {
            throw new InvalidArgumentException('Message is not valid json');
        }

        foreach (['id', 'channel', 'recipient', 'subject'] as $field) {
            if (! isset($data[$field]) || ! is_string($data[$field])) {
                throw new InvalidArgumentException("Message misses field {$field}");
            }
        }

        return new self(
            id: $data['id'],
            channel: Channel::from($data['channel']),
            recipient: $data['recipient'],
            subject: $data['subject'],
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            priority: Priority::tryFrom($data['priority'] ?? '') ?? Priority::Normal,
            attempt: is_int($data['attempt'] ?? null) ? $data['attempt'] : 0,
        );
    }

    public function withAttempt(int $attempt): self
    {
        return new self(
            id: $this->id,
            channel: $this->channel,
            recipient: $this->recipient,
            subject: $this->subject,
            payload: $this->payload,
            priority: $this->priority,
            attempt: $attempt,
        );
    }
}
