<?php

declare(strict_types=1);

namespace App\Domain\SentinelDemo;

enum NodeStatus: string
{
    case UP = 'up';
    case DOWN = 'down';
    case PROMOTED = 'promoted';
}
