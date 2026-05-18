<?php

declare(strict_types=1);

namespace App\Application\SentinelDemo\GetClusterTopology;

use App\Domain\SentinelDemo\ClusterTopology;
use App\Domain\SentinelDemo\RedisNode;
use App\Domain\SentinelDemo\SentinelNode;

final readonly class GetClusterTopologyResponse
{
    /**
     * @param list<RedisNode>    $replicas
     * @param list<SentinelNode> $sentinels
     */
    public function __construct(
        public ?RedisNode $primary,
        public array $replicas,
        public array $sentinels,
        public ?\DateTimeImmutable $lastFailoverAt = null,
    ) {
    }

    public static function fromTopology(ClusterTopology $topology): self
    {
        return new self(
            primary: $topology->getPrimary(),
            replicas: $topology->getReplicas(),
            sentinels: $topology->getSentinels(),
            lastFailoverAt: $topology->getLastFailoverAt(),
        );
    }
}
