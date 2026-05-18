<?php

declare(strict_types=1);

namespace App\Domain\SentinelDemo;

final readonly class SentinelNode
{
    public function __construct(
        private string $id,
        private string $host,
        private int $port,
        private NodeStatus $status,
    ) {
    }

    public static function create(
        string $id,
        string $host,
        int $port,
        NodeStatus $status = NodeStatus::UP,
    ): self {
        return new self($id, $host, $port, $status);
    }

    public function getId(): string
    {
        return $this->id;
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
