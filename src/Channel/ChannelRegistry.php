<?php

declare(strict_types=1);

namespace Notifier\Channel;

use Notifier\Notification;
use RuntimeException;

final class ChannelRegistry
{
    /** @var list<ChannelInterface> */
    private array $channels = [];

    public function register(ChannelInterface $channel): void
    {
        $this->channels[] = $channel;
    }

    public function for(Notification $notification): ChannelInterface
    {
        foreach ($this->channels as $channel) {
            if ($channel->supports($notification)) {
                return $channel;
            }
        }

        throw new RuntimeException("No channel registered for {$notification->channel->value}");
    }
}
