<?php

declare(strict_types=1);

namespace App\Domain\SentinelDemo;

enum NodeRole: string
{
    case PRIMARY = 'primary';
    case REPLICA = 'replica';
}
