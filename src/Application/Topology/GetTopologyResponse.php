<?php

declare(strict_types=1);

namespace App\Application\Topology;

use App\Domain\ClusterTopology;
use App\Domain\RedisNode;
use App\Domain\SentinelNode;

final readonly class GetTopologyResponse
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
