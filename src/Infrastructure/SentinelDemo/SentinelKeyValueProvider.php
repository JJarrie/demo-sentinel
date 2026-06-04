<?php

declare(strict_types=1);

namespace App\Infrastructure\SentinelDemo;

use App\Application\SentinelDemo\GetKeyValue\GetKeyValueResponse;
use App\Application\SentinelDemo\GetKeyValue\KeyValueProvider;
use App\Application\SentinelDemo\SetKeyValue\KeyValueWriter;
use App\Domain\SentinelDemo\NodeRole;
use App\Domain\SentinelDemo\ReplicaValue;
use Predis\Client;

final class SentinelKeyValueProvider implements KeyValueProvider, KeyValueWriter
{
    /** @var list<SentinelAddress> */
    private readonly array $sentinelAddresses;

    public function __construct(
        string $sentinelAddresses,
        private readonly string $masterName,
        private readonly float $connectTimeoutSeconds = 0.5,
    ) {
        $this->sentinelAddresses = SentinelAddress::listFromString($sentinelAddresses);
    }

    public function get(string $key): GetKeyValueResponse
    {
        [$sentinelClient, $connectedAddress] = $this->connectToFirstAvailableSentinel();

        try {
            $masterAddr = $this->resolveMasterAddress($sentinelClient);
            $rawReplicas = $this->safeExecuteRaw($sentinelClient, ['SENTINEL', 'REPLICAS', $this->masterName]);
        } finally {
            $sentinelClient->disconnect();
        }

        $masterHost = $masterAddr[0];
        $masterPort = $masterAddr[1];

        $value = $this->directGet($masterHost, $masterPort, $key);
        $replicaValues = $this->readFromReplicas($rawReplicas, $key, $value);

        return new GetKeyValueResponse(
            key: $key,
            value: $value,
            exists: $value !== null,
            sourceSentinelId: $connectedAddress->asString(),
            sourceNodeId: $masterHost.':'.$masterPort,
            sourceRole: NodeRole::PRIMARY,
            replicaValues: $replicaValues,
        );
    }

    public function set(string $key, string $value): void
    {
        [$sentinelClient] = $this->connectToFirstAvailableSentinel();

        try {
            $masterAddr = $this->resolveMasterAddress($sentinelClient);
        } finally {
            $sentinelClient->disconnect();
        }

        $masterClient = $this->makeDirectClient($masterAddr[0], $masterAddr[1]);
        try {
            $masterClient->connect();
            $masterClient->set($key, $value);
        } finally {
            $masterClient->disconnect();
        }
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function resolveMasterAddress(Client $sentinelClient): array
    {
        $raw = $this->safeExecuteRaw($sentinelClient, ['SENTINEL', 'GET-MASTER-ADDR-BY-NAME', $this->masterName]);

        if (!is_array($raw) || count($raw) < 2) {
            throw new \RuntimeException(sprintf('Could not resolve master address for "%s".', $this->masterName));
        }

        return [(string) $raw[0], (int) $raw[1]];
    }

    private function directGet(string $host, int $port, string $key): ?string
    {
        $client = $this->makeDirectClient($host, $port);
        try {
            $client->connect();
            $value = $client->get($key);

            return is_string($value) ? $value : null;
        } finally {
            $client->disconnect();
        }
    }

    /**
     * @param mixed $rawReplicas
     *
     * @return list<ReplicaValue>
     */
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
            $info = self::flatToAssoc($entry);
            $host = $info['ip'] ?? '';
            $port = isset($info['port']) ? (int) $info['port'] : 0;
            if ($host === '' || $port <= 0) {
                continue;
            }

            $nodeId = $host.':'.$port;
            if (isset($deduped[$nodeId])) {
                continue;
            }

            try {
                $replicaValue = $this->directGet($host, $port, $key);
                $deduped[$nodeId] = new ReplicaValue(
                    nodeId: $nodeId,
                    value: $replicaValue,
                    synced: $replicaValue === $primaryValue,
                );
            } catch (\Throwable) {
                $deduped[$nodeId] = new ReplicaValue(nodeId: $nodeId, value: null, synced: false);
            }
        }

        return array_values($deduped);
    }

    /**
     * @return array{0: Client, 1: SentinelAddress}
     */
    private function connectToFirstAvailableSentinel(): array
    {
        $lastError = null;
        foreach ($this->sentinelAddresses as $address) {
            $client = new Client([
                'scheme' => 'tcp',
                'host' => $address->host,
                'port' => $address->port,
                'timeout' => $this->connectTimeoutSeconds,
                'read_write_timeout' => $this->connectTimeoutSeconds,
            ]);

            try {
                $client->connect();

                return [$client, $address];
            } catch (\Throwable $e) {
                $lastError = $e;
            }
        }

        throw SentinelUnreachableException::forAddresses($this->sentinelAddresses, $lastError);
    }

    private function makeDirectClient(string $host, int $port): Client
    {
        return new Client([
            'scheme' => 'tcp',
            'host' => $host,
            'port' => $port,
            'timeout' => $this->connectTimeoutSeconds,
            'read_write_timeout' => $this->connectTimeoutSeconds,
        ]);
    }

    /**
     * @param list<string> $command
     */
    private function safeExecuteRaw(Client $client, array $command): mixed
    {
        try {
            return $client->executeRaw($command);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<int|string, mixed> $pairs
     *
     * @return array<string, string>
     */
    private static function flatToAssoc(array $pairs): array
    {
        $values = array_values($pairs);
        $result = [];
        $count = count($values);
        for ($i = 0; $i + 1 < $count; $i += 2) {
            $result[(string) $values[$i]] = (string) $values[$i + 1];
        }

        return $result;
    }
}
