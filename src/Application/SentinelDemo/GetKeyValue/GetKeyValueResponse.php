<?php

declare(strict_types=1);

namespace App\Application\SentinelDemo\GetKeyValue;

use App\Domain\SentinelDemo\NodeRole;
use App\Domain\SentinelDemo\ReplicaValue;

final readonly class GetKeyValueResponse
{
    /**
     * @param list<ReplicaValue> $replicaValues
     */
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
