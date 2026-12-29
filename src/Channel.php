<?php

declare(strict_types=1);

namespace Notifier;

enum Channel: string
{
    case Email = 'email';
    case Telegram = 'telegram';
    case Log = 'log';
}
