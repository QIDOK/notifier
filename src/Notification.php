<?php

declare(strict_types=1);

namespace Notifier;

use InvalidArgumentException;

/**
 * A notification to deliver: which channel, to whom, with what payload.
 * The payload is already rendered - the producer owns templating,
 * the notifier only delivers.
 */
final readonly class Notification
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
        public Priority $priority = Priority::Normal,
    ) {
        if ($recipient === '') {
            throw new InvalidArgumentException('Recipient must not be empty');
        }
    }
}
