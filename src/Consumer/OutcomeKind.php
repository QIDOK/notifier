<?php

declare(strict_types=1);

namespace Notifier\Consumer;

enum OutcomeKind: string
{
    case Delivered = 'delivered';
    case Duplicate = 'duplicate';
    case Retry = 'retry';
    case DeadLetter = 'dead_letter';
}
