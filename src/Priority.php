<?php

declare(strict_types=1);

namespace Notifier;

enum Priority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
}
