<?php

declare(strict_types=1);

namespace App\Infrastructure\Sentinel;

use App\Application\KeyValue\GetKeyValueResponse;
use App\Application\KeyValue\KeyValueProvider;
use App\Application\KeyValue\KeyValueWriter;
use App\Domain\NodeRole;
use App\Domain\ReplicaValue;
use App\Infrastructure\Redis\RedisAddress;
use App\Infrastructure\Redis\RedisClientFactory;
use Predis\Client;

final class SentinelKeyValueProvider implements KeyValueProvider, KeyValueWriter
{
    /** @var list<RedisAddress> */
    private readonly array $sentinelAddresses;

    public function __construct(
        string $sentinelAddresses,
        private readonly string $masterName,
        private readonly float $connectTimeoutSeconds = 0.5,
    ) {
        $this->sentinelAddresses = RedisAddress::listFromString($sentinelAddresses);
    }

    public function get(string $key): GetKeyValueResponse
    {
        [$sentinelClient, $connectedAddress] = SentinelConnector::connect($this->sentinelAddresses, $this->connectTimeoutSeconds);

        try {
            [$masterHost, $masterPort] = $this->resolveMasterAddress($sentinelClient);
            $rawReplicas = SentinelProtocol::safeExecuteRaw($sentinelClient, ['SENTINEL', 'REPLICAS', $this->masterName]);
        } finally {
            $sentinelClient->disconnect();
        }

        $value = $this->directGet($masterHost, $masterPort, $key);

        return new GetKeyValueResponse(
            key: $key,
            value: $value,
            exists: $value !== null,
            sourceSentinelId: $connectedAddress->asString(),
            sourceNodeId: $masterHost.':'.$masterPort,
            sourceRole: NodeRole::PRIMARY,
            replicaValues: $this->readFromReplicas($rawReplicas, $key, $value),
        );
    }

    public function set(string $key, string $value): void
    {
        [$sentinelClient] = SentinelConnector::connect($this->sentinelAddresses, $this->connectTimeoutSeconds);

        try {
            [$masterHost, $masterPort] = $this->resolveMasterAddress($sentinelClient);
        } finally {
            $sentinelClient->disconnect();
        }

        $client = RedisClientFactory::make($masterHost, $masterPort, $this->connectTimeoutSeconds);
        try {
            $client->connect();
            $client->set($key, $value);
        } finally {
            $client->disconnect();
        }
    }

    /** @return array{0: string, 1: int} */
    private function resolveMasterAddress(Client $sentinelClient): array
    {
        $raw = SentinelProtocol::safeExecuteRaw($sentinelClient, ['SENTINEL', 'GET-MASTER-ADDR-BY-NAME', $this->masterName]);

        if (!is_array($raw) || count($raw) < 2) {
            throw new \RuntimeException(sprintf('Could not resolve master address for "%s".', $this->masterName));
        }

        return [(string) $raw[0], (int) $raw[1]];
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

    /** @return list<ReplicaValue> */
    private function readFromReplicas(mixed $rawReplicas, string $key, ?string $primaryValue): array
    {
        if (!is_array($rawReplicas)) {
            return [];
        }

        /** @var array<string, ReplicaValue> $deduped keyed by host:port */
        $deduped = [];
        foreach ($rawReplicas as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $info = SentinelProtocol::flatToAssoc($entry);
            $host = $info['ip'] ?? '';
            $port = isset($info['port']) ? (int) $info['port'] : 0;
            if ($host === '' || $port <= 0 || isset($deduped[$host.':'.$port])) {
                continue;
            }

            $nodeId = $host.':'.$port;
            try {
                $replicaValue = $this->directGet($host, $port, $key);
                $deduped[$nodeId] = new ReplicaValue(nodeId: $nodeId, value: $replicaValue, synced: $replicaValue === $primaryValue);
            } catch (\Throwable) {
                $deduped[$nodeId] = new ReplicaValue(nodeId: $nodeId, value: null, synced: false);
            }
        }

        return array_values($deduped);
    }
}
