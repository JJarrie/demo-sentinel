<?php

declare(strict_types=1);

namespace App\Domain\SentinelDemo;

final readonly class ClusterTopology
{
    /**
     * @param list<RedisNode>    $replicas
     * @param list<SentinelNode> $sentinels
     */
    public function __construct(
        private ?RedisNode $primary,
        private array $replicas,
        private array $sentinels,
        private ?\DateTimeImmutable $lastFailoverAt = null,
    ) {
    }

    public function getPrimary(): ?RedisNode
    {
        return $this->primary;
    }

    /**
     * @return list<RedisNode>
     */
    public function getReplicas(): array
    {
        return $this->replicas;
    }

    /**
     * @return list<SentinelNode>
     */
    public function getSentinels(): array
    {
        return $this->sentinels;
    }

    public function getLastFailoverAt(): ?\DateTimeImmutable
    {
        return $this->lastFailoverAt;
    }

    public function hasPrimary(): bool
    {
        return $this->primary !== null;
    }

    /**
     * @return list<string>
     */
    public function getReplicaIds(): array
    {
        return array_map(
            static fn (RedisNode $replica): string => $replica->getId(),
            $this->replicas,
        );
    }
}
