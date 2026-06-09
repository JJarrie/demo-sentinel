<?php

declare(strict_types=1);

namespace App\Infrastructure\Direct;

use App\Application\Promotion\ReplicaPromoter;
use App\Infrastructure\Redis\RedisAddress;
use App\Infrastructure\Redis\RedisClientFactory;
use App\Infrastructure\Redis\RedisInfoParser;

final class DirectReplicaPromoter implements ReplicaPromoter
{
    /** @var list<RedisAddress> */
    private readonly array $nodeAddresses;

    public function __construct(
        string $nodeAddresses,
        /**
         * Hostname used in REPLICAOF commands — must be resolvable from
         * inside the Redis containers (e.g. "host.docker.internal").
         */
        private readonly string $internalHost,
        private readonly float $connectTimeoutSeconds = 0.5,
    ) {
        $this->nodeAddresses = RedisAddress::listFromString($nodeAddresses);
    }

    public function promote(string $host, int $port): void
    {
        $oldMaster = $this->findCurrentMaster(excludeHost: $host, excludePort: $port);

        $this->run($host, $port, ['REPLICAOF', 'NO', 'ONE']);

        if ($oldMaster !== null) {
            $this->run($oldMaster->host, $oldMaster->port, ['REPLICAOF', $this->internalHost, (string) $port]);
        }
    }

    private function findCurrentMaster(string $excludeHost, int $excludePort): ?RedisAddress
    {
        foreach ($this->nodeAddresses as $address) {
            if ($address->host === $excludeHost && $address->port === $excludePort) {
                continue;
            }

            $client = RedisClientFactory::make($address->host, $address->port, $this->connectTimeoutSeconds);
            try {
                $client->connect();
                $info = RedisInfoParser::parse((string) $client->executeRaw(['INFO', 'replication']));
                if (($info['role'] ?? '') === 'master') {
                    return $address;
                }
            } catch (\Throwable) {
            } finally {
                try {
                    $client->disconnect();
                } catch (\Throwable) {
                }
            }
        }

        return null;
    }

    /** @param list<string> $command */
    private function run(string $host, int $port, array $command): void
    {
        $client = RedisClientFactory::make($host, $port, $this->connectTimeoutSeconds);
        try {
            $client->connect();
            $client->executeRaw($command);
        } finally {
            $client->disconnect();
        }
    }
}
