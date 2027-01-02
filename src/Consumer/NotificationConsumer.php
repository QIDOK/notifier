<?php

declare(strict_types=1);

namespace Notifier\Consumer;

use Notifier\Channel\ChannelException;
use Notifier\Channel\ChannelRegistry;
use Notifier\Idempotency\ProcessedStore;
use Notifier\Kafka\NotificationMessage;
use Notifier\RateLimit\RedisRateLimiter;
use Notifier\RateLimit\TokenBucket;
use Notifier\Retry\RetryPolicy;

/**
 * The delivery pipeline for one message, with kafka nowhere in sight.
 * Keeping the broker out of this class is what makes the failure
 * routing testable - the consumer loop in the worker only translates
 * between kafka messages and method calls.
 */
final readonly class NotificationConsumer
{
    public function __construct(
        private ChannelRegistry $channels,
        private ProcessedStore $processed,
        private RetryPolicy $retryPolicy,
        private ?RedisRateLimiter $rateLimiter = null,
    ) {
    }

    /**
     * @return Outcome what the worker should do with the message:
     *                 commit it, requeue to a retry topic, or route to the dlq
     */
    public function handle(NotificationMessage $message): Outcome
    {
        $notification = $message->toNotification();

        if (! $this->processed->claim($message->id, 7 * 24 * 3600)) {
            return Outcome::duplicate();
        }

        if ($this->rateLimiter !== null && ! $this->rateLimiter->isAllowed(
            'channel:'.$notification->channel->value,
            new TokenBucket(capacity: 20.0, refillPerSecond: 5.0),
        )) {
            // not a failure - the world is just busy. try again soon
            return Outcome::retry(
                topic: $this->retryPolicy->retryTopicFor(max(1, $message->attempt)),
                attempt: max(1, $message->attempt),
                reason: 'rate limited',
            );
        }

        try {
            $this->channels->for($notification)->send($notification);

            return Outcome::delivered();
        } catch (ChannelException $e) {
            if (! $this->retryPolicy->shouldRetry($message->attempt + 1, $e->transient)) {
                return Outcome::deadLetter(reason: $e->getMessage());
            }

            return Outcome::retry(
                topic: $this->retryPolicy->retryTopicFor($message->attempt + 1),
                attempt: $message->attempt + 1,
                reason: $e->getMessage(),
            );
        }
    }
}
