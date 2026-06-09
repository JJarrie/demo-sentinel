<?php

declare(strict_types=1);

namespace App\Application\KeyValue;

use App\Domain\NodeRole;
use App\Domain\ReplicaValue;

final readonly class GetKeyValueResponse
{
    /** @param list<ReplicaValue> $replicaValues */
    public function __construct(
        public string $key,
        public ?string $value,
        public bool $exists,
        public string $sourceSentinelId,
        public string $sourceNodeId,
        public NodeRole $sourceRole,
        public array $replicaValues,
    ) {
    }
}
