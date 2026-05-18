<?php

declare(strict_types=1);

namespace App\Domain\SentinelDemo;

final readonly class RedisNode
{
    public function __construct(
        private string $id,
        private NodeRole $role,
        private string $host,
        private int $port,
        private NodeStatus $status,
    ) {
    }

    public static function primary(
        string $id,
        string $host,
        int $port,
        NodeStatus $status = NodeStatus::UP,
    ): self {
        return new self($id, NodeRole::PRIMARY, $host, $port, $status);
    }

    public static function replica(
        string $id,
        string $host,
        int $port,
        NodeStatus $status = NodeStatus::UP,
    ): self {
        return new self($id, NodeRole::REPLICA, $host, $port, $status);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getRole(): NodeRole
    {
        return $this->role;
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function getPort(): int
    {
        return $this->port;
    }

    public function getStatus(): NodeStatus
    {
        return $this->status;
    }
}
