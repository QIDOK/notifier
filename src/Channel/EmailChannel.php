<?php

declare(strict_types=1);

namespace Notifier\Channel;

use Notifier\Channel;
use Notifier\Notification;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Throwable;

final class EmailChannel implements ChannelInterface
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $from,
    ) {
    }

    public function send(Notification $notification): void
    {
        if (! filter_var($notification->recipient, FILTER_VALIDATE_EMAIL)) {
            // a bad address will never become good - no point retrying
            throw ChannelException::permanent("Invalid email recipient: {$notification->recipient}");
        }

        $email = (new Email())
            ->from($this->from)
            ->to($notification->recipient)
            ->subject($notification->subject)
            ->text($notification->payload['body'] ?? $notification->subject);

        try {
            $this->mailer->send($email);
        } catch (Throwable $e) {
            throw ChannelException::transient('SMTP error: '.$e->getMessage());
        }
    }

    public function supports(Notification $notification): bool
    {
        return $notification->channel === Channel::Email;
    }
}
