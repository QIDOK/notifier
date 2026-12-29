<?php

declare(strict_types=1);

namespace Notifier\Channel;

use Notifier\Channel;
use Notifier\Notification;

/**
 * Dev channel - writes to stdout. Handy for local work and as the
 * default in tests of the consumer pipeline.
 */
final class LogChannel implements ChannelInterface
{
    /** @var list<string> captured lines, for tests */
    private array $captured = [];

    public function __construct(
        private readonly bool $echo = true,
    ) {
    }

    public function send(Notification $notification): void
    {
        $line = sprintf(
            '[%s] to=%s subject="%s"',
            $notification->channel->value,
            $notification->recipient,
            $notification->subject,
        );

        $this->captured[] = $line;

        if ($this->echo) {
            echo $line."\n";
        }
    }

    public function supports(Notification $notification): bool
    {
        return $notification->channel === Channel::Log;
    }

    /**
     * @return list<string>
     */
    public function captured(): array
    {
        return $this->captured;
    }
}
