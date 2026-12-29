<?php

declare(strict_types=1);

namespace Notifier\Channel;

use RuntimeException;

final class ChannelException extends RuntimeException
{
    /**
     * Transient failures are worth retrying - a 5xx, a timeout.
     * Permanent ones are not - a malformed recipient will never
     * become valid no matter how many times we retry.
     */
    public function __construct(
        string $message,
        public readonly bool $transient = true,
    ) {
        parent::__construct($message);
    }

    public static function transient(string $message): self
    {
        return new self($message, true);
    }

    public static function permanent(string $message): self
    {
        return new self($message, false);
    }
}
