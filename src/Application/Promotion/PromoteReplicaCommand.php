<?php

declare(strict_types=1);

namespace App\Application\Promotion;

final readonly class PromoteReplicaCommand
{
    public function __construct(
        public string $host,
        public int $port,
    ) {
    }
}
