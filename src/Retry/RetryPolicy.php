<?php

declare(strict_types=1);

namespace Notifier\Retry;

/**
 * Decides what happens to a failed delivery: retry later or give up
 * to the dead letter topic. Pure logic, no io - the kafka wiring is
 * elsewhere and this stays trivially unit-testable.
 *
 * Backoff grows exponentially per attempt: 1m, 10m, 1h. The delays
 * double as topic names, because the retry topics ARE the delay
 * mechanism - kafka has no per-message delayed delivery, so the
 * consumer of a retry topic simply waits until the message's time
 * has come before handling it.
 */
final readonly class RetryPolicy
{
    /**
     * @param list<int> $delaysSeconds ascending retry delays
     */
    public function __construct(
        public array $delaysSeconds = [60, 600, 3600],
    ) {
    }

    public function shouldRetry(int $attempt, bool $transient): bool
    {
        if (! $transient) {
            return false;
        }

        // attempt is 1-based and there is a delay for every retry we allow,
        // so with three delays attempts 1, 2 and 3 all get to run
        return $attempt <= count($this->delaysSeconds);
    }

    /**
     * Delay before the given attempt number (1-based) should run.
     */
    public function delayFor(int $attempt): int
    {
        return $this->delaysSeconds[$attempt - 1] ?? $this->delaysSeconds[count($this->delaysSeconds) - 1];
    }

    /**
     * Retry topic for the given attempt, mirroring the delay.
     */
    public function retryTopicFor(int $attempt): string
    {
        return 'notifications.retry.'.$this->humanize($this->delayFor($attempt));
    }

    public function deadLetterTopic(): string
    {
        return 'notifications.dlq';
    }

    private function humanize(int $seconds): string
    {
        return match (true) {
            $seconds % 3600 === 0 => intdiv($seconds, 3600).'h',
            $seconds % 60 === 0 => intdiv($seconds, 60).'m',
            default => $seconds.'s',
        };
    }
}
