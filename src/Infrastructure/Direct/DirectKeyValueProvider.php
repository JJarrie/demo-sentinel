<?php

declare(strict_types=1);

namespace App\Infrastructure\Direct;

use App\Application\KeyValue\GetKeyValueResponse;
use App\Application\KeyValue\KeyValueProvider;
use App\Application\KeyValue\KeyValueWriter;
use App\Domain\NodeRole;
use App\Domain\ReplicaValue;
use App\Infrastructure\Redis\RedisAddress;
use App\Infrastructure\Redis\RedisClientFactory;
use App\Infrastructure\Redis\RedisInfoParser;

/**
 * Reads and writes key/value pairs by probing each known Redis node directly
 * (via INFO replication) to locate the current master. Used as fallback when
 * no Sentinel is reachable yet.
 */
final class DirectKeyValueProvider implements KeyValueProvider, KeyValueWriter
{
    /** @var list<RedisAddress> */
    private readonly array $nodeAddresses;

    public function __construct(
        string $nodeAddresses,
        private readonly float $connectTimeoutSeconds = 0.5,
    ) {
        $this->nodeAddresses = RedisAddress::listFromString($nodeAddresses);
    }

    public function get(string $key): GetKeyValueResponse
    {
        [$masterHost, $masterPort, $replicaAddresses] = $this->discoverTopology();

        $value = $this->directGet($masterHost, $masterPort, $key);

        $replicaValues = [];
        foreach ($replicaAddresses as $addr) {
            $nodeId = $addr->asString();
            try {
                $replicaValue = $this->directGet($addr->host, $addr->port, $key);
                $replicaValues[] = new ReplicaValue(nodeId: $nodeId, value: $replicaValue, synced: $replicaValue === $value);
            } catch (\Throwable) {
                $replicaValues[] = new ReplicaValue(nodeId: $nodeId, value: null, synced: false);
            }
        }

        return new GetKeyValueResponse(
            key: $key,
            value: $value,
            exists: $value !== null,
            sourceSentinelId: '',
            sourceNodeId: $masterHost.':'.$masterPort,
            sourceRole: NodeRole::PRIMARY,
            replicaValues: $replicaValues,
        );
    }

    public function set(string $key, string $value): void
    {
        [$masterHost, $masterPort] = $this->discoverTopology();

        $client = RedisClientFactory::make($masterHost, $masterPort, $this->connectTimeoutSeconds);
        try {
            $client->connect();
            $client->set($key, $value);
        } finally {
            $client->disconnect();
        }
    }

    /** @return array{0: string, 1: int, 2: list<RedisAddress>} */
    private function discoverTopology(): array
    {
        $masterHost = null;
        $masterPort = null;
        /** @var list<RedisAddress> $replicaAddresses */
        $replicaAddresses = [];

        foreach ($this->nodeAddresses as $address) {
            $client = RedisClientFactory::make($address->host, $address->port, $this->connectTimeoutSeconds);
            try {
                $client->connect();
                $info = RedisInfoParser::parse((string) $client->executeRaw(['INFO', 'replication']));

                match ($info['role'] ?? '') {
                    'master' => [$masterHost, $masterPort] = [$address->host, $address->port],
                    'slave'  => $replicaAddresses[] = $address,
                    default  => null,
                };
            } catch (\Throwable) {
            } finally {
                try {
                    $client->disconnect();
                } catch (\Throwable) {
                }
            }
        }

        if ($masterHost === null || $masterPort === null) {
            throw new \RuntimeException('No Redis master found among configured nodes.');
        }

        return [$masterHost, $masterPort, $replicaAddresses];
    }

    private function directGet(string $host, int $port, string $key): ?string
    {
        $client = RedisClientFactory::make($host, $port, $this->connectTimeoutSeconds);
        try {
            $client->connect();
            $value = $client->get($key);

            return is_string($value) ? $value : null;
        } finally {
            $client->disconnect();
        }
    }
}
