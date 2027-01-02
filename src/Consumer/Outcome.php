<?php

declare(strict_types=1);

namespace Notifier\Consumer;

/**
 * What happened to a message, and what the worker owes kafka for it.
 */
final readonly class Outcome
{
    private function __construct(
        public OutcomeKind $kind,
        public ?string $retryTopic = null,
        public ?int $attempt = null,
        public ?string $reason = null,
    ) {
    }

    public static function delivered(): self
    {
        return new self(OutcomeKind::Delivered);
    }

    public static function duplicate(): self
    {
        return new self(OutcomeKind::Duplicate);
    }

    public static function retry(string $topic, int $attempt, string $reason): self
    {
        return new self(OutcomeKind::Retry, $topic, $attempt, $reason);
    }

    public static function deadLetter(string $reason): self
    {
        return new self(OutcomeKind::DeadLetter, null, null, $reason);
    }
}
