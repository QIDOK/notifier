<?php

declare(strict_types=1);

namespace Notifier\Tests\Unit;

use Notifier\Channel;
use Notifier\Channel\ChannelException;
use Notifier\Channel\ChannelInterface;
use Notifier\Channel\ChannelRegistry;
use Notifier\Consumer\NotificationConsumer;
use Notifier\Consumer\OutcomeKind;
use Notifier\Idempotency\ProcessedStore;
use Notifier\Kafka\NotificationMessage;
use Notifier\Notification;
use Notifier\Priority;
use Notifier\Retry\RetryPolicy;
use PHPUnit\Framework\TestCase;

final class NotificationConsumerTest extends TestCase
{
    public function test_delivers_fresh_message(): void
    {
        [$consumer, $channel] = $this->pipeline(claimResult: true);

        $outcome = $consumer->handle($this->message());

        self::assertSame(OutcomeKind::Delivered, $outcome->kind);
        self::assertSame(1, $channel->sent);
    }

    public function test_duplicate_is_skipped_without_sending(): void
    {
        [$consumer, $channel] = $this->pipeline(claimResult: false);

        $outcome = $consumer->handle($this->message());

        self::assertSame(OutcomeKind::Duplicate, $outcome->kind);
        self::assertSame(0, $channel->sent);
    }

    public function test_transient_failure_goes_to_first_retry_topic(): void
    {
        [$consumer] = $this->pipeline(claimResult: true, throwOnSend: ChannelException::transient('smtp down'));

        $outcome = $consumer->handle($this->message(attempt: 0));

        self::assertSame(OutcomeKind::Retry, $outcome->kind);
        self::assertSame('notifications.retry.1m', $outcome->retryTopic);
        self::assertSame(1, $outcome->attempt);
    }

    public function test_attempts_exhausted_goes_to_dlq(): void
    {
        [$consumer] = $this->pipeline(claimResult: true, throwOnSend: ChannelException::transient('smtp down'));

        $outcome = $consumer->handle($this->message(attempt: 3));

        self::assertSame(OutcomeKind::DeadLetter, $outcome->kind);
    }

    public function test_permanent_failure_goes_straight_to_dlq(): void
    {
        [$consumer] = $this->pipeline(claimResult: true, throwOnSend: ChannelException::permanent('bad address'));

        $outcome = $consumer->handle($this->message(attempt: 0));

        self::assertSame(OutcomeKind::DeadLetter, $outcome->kind);
    }

    /**
     * @return array{NotificationConsumer, FakeChannel}
     */
    private function pipeline(bool $claimResult, ?ChannelException $throwOnSend = null): array
    {
        $channel = new FakeChannel($throwOnSend);

        $registry = new ChannelRegistry();
        $registry->register($channel);

        $store = new FakeProcessedStore($claimResult);

        $consumer = new NotificationConsumer($registry, $store, new RetryPolicy());

        return [$consumer, $channel];
    }

    private function message(int $attempt = 0): NotificationMessage
    {
        return new NotificationMessage(
            id: 'n-1',
            channel: Channel::Email,
            recipient: 'user@example.com',
            subject: 'hi',
            payload: [],
            priority: Priority::Normal,
            attempt: $attempt,
        );
    }
}

final class FakeChannel implements ChannelInterface
{
    public int $sent = 0;

    public function __construct(
        private readonly ?ChannelException $throw = null,
    ) {
    }

    public function send(Notification $notification): void
    {
        if ($this->throw !== null) {
            throw $this->throw;
        }

        $this->sent++;
    }

    public function supports(Notification $notification): bool
    {
        return true;
    }
}

final class FakeProcessedStore implements ProcessedStore
{
    public function __construct(
        private readonly bool $result,
    ) {
    }

    public function claim(string $key, int $ttlSeconds): bool
    {
        return $this->result;
    }
}
