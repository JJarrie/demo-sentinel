<?php

declare(strict_types=1);

namespace App\Infrastructure\SentinelDemo;

use App\Application\SentinelDemo\GetKeyValue\GetKeyValueResponse;
use App\Application\SentinelDemo\GetKeyValue\KeyValueProvider;
use App\Application\SentinelDemo\SetKeyValue\KeyValueWriter;
use App\Domain\SentinelDemo\NodeRole;
use App\Domain\SentinelDemo\ReplicaValue;
use Predis\Client;

/**
 * Reads and writes key/value pairs by probing each known Redis node directly
 * (via INFO replication) to locate the current master. Used as fallback when
 * no Sentinel is reachable yet.
 */
final class DirectKeyValueProvider implements KeyValueProvider, KeyValueWriter
{
    /** @var list<SentinelAddress> */
    private readonly array $nodeAddresses;

    public function __construct(
        string $nodeAddresses,
        private readonly float $connectTimeoutSeconds = 0.5,
    ) {
        $this->nodeAddresses = SentinelAddress::listFromString($nodeAddresses);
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
                $replicaValues[] = new ReplicaValue(
                    nodeId: $nodeId,
                    value: $replicaValue,
                    synced: $replicaValue === $value,
                );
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

        $client = $this->makeDirectClient($masterHost, $masterPort);
        try {
            $client->connect();
            $client->set($key, $value);
        } finally {
            $client->disconnect();
        }
    }

    /**
     * @return array{0: string, 1: int, 2: list<SentinelAddress>}
     */
    private function discoverTopology(): array
    {
        $masterHost = null;
        $masterPort = null;
        /** @var list<SentinelAddress> $replicaAddresses */
        $replicaAddresses = [];

        foreach ($this->nodeAddresses as $address) {
            $client = new Client([
                'scheme' => 'tcp',
                'host' => $address->host,
                'port' => $address->port,
                'timeout' => $this->connectTimeoutSeconds,
                'read_write_timeout' => $this->connectTimeoutSeconds,
            ]);

            try {
                $client->connect();
                $raw = $client->executeRaw(['INFO', 'replication']);
                $info = self::parseInfoString(is_string($raw) ? $raw : '');

                match ($info['role'] ?? '') {
                    'master' => [$masterHost, $masterPort] = [$address->host, $address->port],
                    'slave'  => $replicaAddresses[] = $address,
                    default  => null,
                };
            } catch (\Throwable) {
                // node unreachable, skip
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
        $client = $this->makeDirectClient($host, $port);
        try {
            $client->connect();
            $value = $client->get($key);

            return is_string($value) ? $value : null;
        } finally {
            $client->disconnect();
        }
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
     * @return array<string, string>
     */
    private static function parseInfoString(string $raw): array
    {
        $result = [];
        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $colon = strpos($line, ':');
            if ($colon === false) {
                continue;
            }
            $result[substr($line, 0, $colon)] = substr($line, $colon + 1);
        }

        return $result;
    }
}
