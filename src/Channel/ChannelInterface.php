<?php

declare(strict_types=1);

namespace Notifier\Channel;

use Notifier\Notification;

interface ChannelInterface
{
    /**
     * Deliver the notification. Throws ChannelException on failure -
     * the consumer decides what to do about it (retry or dlq).
     */
    public function send(Notification $notification): void;

    public function supports(Notification $notification): bool;
}
