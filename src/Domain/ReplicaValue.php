<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class ReplicaValue
{
    public function __construct(
        public string $nodeId,
        public ?string $value,
        public bool $synced,
    ) {
    }
}
