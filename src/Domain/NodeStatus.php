<?php

declare(strict_types=1);

namespace App\Domain;

enum NodeStatus: string
{
    case UP = 'up';
    case DOWN = 'down';
    case PROMOTED = 'promoted';
}
