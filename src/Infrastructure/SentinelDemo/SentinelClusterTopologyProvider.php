<?php

declare(strict_types=1);

namespace App\Infrastructure\SentinelDemo;

use App\Application\SentinelDemo\GetClusterTopology\ClusterTopologyProvider;
use App\Domain\SentinelDemo\ClusterTopology;
use App\Domain\SentinelDemo\NodeStatus;
use App\Domain\SentinelDemo\RedisNode;
use App\Domain\SentinelDemo\SentinelNode;
use Predis\Client;

/**
 * Queries a Redis Sentinel quorum to build the current cluster topology.
 *
 * Implementation notes:
 *  - SENTINEL MASTER / REPLICAS / SENTINELS return flat key/value lists,
 *    which we re-hydrate into associative arrays.
 *  - Node status is derived from the Sentinel "flags" field. Flags like
 *    "s_down", "o_down" or "disconnected" map to NodeStatus::DOWN.
 *  - The first Sentinel that accepts a TCP connection is used; the
 *    others act as fallbacks in case some are themselves down.
 *  - Replicas and sentinels are deduplicated by host:port. Sentinel keeps
 *    stale entries for a while after a node restarts with a new runid,
 *    which would otherwise show the same node twice in the UI.
 */
final class SentinelClusterTopologyProvider implements ClusterTopologyProvider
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

    public function getCurrentTopology(): ClusterTopology
    {
        [$client, $connectedAddress] = $this->connectToFirstAvailableSentinel();

        try {
            $primary = $this->fetchPrimary($client);
            $replicas = $this->fetchReplicas($client, $primary);
            $sentinels = $this->fetchSentinels($client, $connectedAddress);
        } finally {
            $client->disconnect();
        }

        return new ClusterTopology($primary, $replicas, $sentinels);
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

    private function fetchPrimary(Client $client): ?RedisNode
    {
        $raw = $this->safeExecuteRaw($client, ['SENTINEL', 'MASTER', $this->masterName]);
        if (!is_array($raw) || $raw === []) {
            return null;
        }

        $info = self::flatToAssoc($raw);
        $host = $info['ip'] ?? '';
        $port = isset($info['port']) ? (int) $info['port'] : 0;
        if ($host === '' || $port <= 0) {
            return null;
        }

        return RedisNode::primary(
            id: $host.':'.$port,
            host: $host,
            port: $port,
            status: self::statusFromFlags($info['flags'] ?? ''),
        );
    }

    /**
     * @return list<RedisNode>
     */
    private function fetchReplicas(Client $client, ?RedisNode $primary): array
    {
        $raw = $this->safeExecuteRaw($client, ['SENTINEL', 'REPLICAS', $this->masterName]);
        if (!is_array($raw)) {
            return [];
        }

        /** @var array<string, RedisNode> $deduped keyed by "host:port" */
        $deduped = [];
        $primaryAddress = $primary !== null
            ? $primary->getHost().':'.$primary->getPort()
            : null;

        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $info = self::flatToAssoc($entry);
            $host = $info['ip'] ?? '';
            $port = isset($info['port']) ? (int) $info['port'] : 0;
            if ($host === '' || $port <= 0) {
                continue;
            }

            $address = $host.':'.$port;

            // Defensive: Sentinel briefly lists the freshly promoted node
            // as both the master and a replica during the failover window.
            if ($address === $primaryAddress) {
                continue;
            }

            $candidate = RedisNode::replica(
                id: $address,
                host: $host,
                port: $port,
                status: self::statusFromFlags($info['flags'] ?? ''),
            );

            $deduped[$address] = self::pickFreshest($deduped[$address] ?? null, $candidate);
        }

        return array_values($deduped);
    }

    /**
     * @return list<SentinelNode>
     */
    private function fetchSentinels(Client $client, SentinelAddress $connectedAddress): array
    {
        $connectedAddressString = $connectedAddress->asString();

        /** @var array<string, SentinelNode> $deduped keyed by "host:port" */
        $deduped = [
            // The Sentinel we talked to is, by definition, reachable.
            $connectedAddressString => SentinelNode::create(
                id: $connectedAddressString,
                host: $connectedAddress->host,
                port: $connectedAddress->port,
                status: NodeStatus::UP,
            ),
        ];

        $raw = $this->safeExecuteRaw($client, ['SENTINEL', 'SENTINELS', $this->masterName]);
        if (!is_array($raw)) {
            return array_values($deduped);
        }

        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $info = self::flatToAssoc($entry);
            $host = $info['ip'] ?? '';
            $port = isset($info['port']) ? (int) $info['port'] : 0;
            if ($host === '' || $port <= 0) {
                continue;
            }

            $address = $host.':'.$port;
            $candidate = SentinelNode::create(
                id: $address,
                host: $host,
                port: $port,
                status: self::statusFromFlags($info['flags'] ?? ''),
            );

            if (isset($deduped[$address])
                && $deduped[$address]->getStatus() === NodeStatus::UP) {
                continue;
            }

            $deduped[$address] = $candidate;
        }

        return array_values($deduped);
    }

    /**
     * Prefer the entry whose status is UP; otherwise keep the latest one.
     */
    private static function pickFreshest(?RedisNode $current, RedisNode $candidate): RedisNode
    {
        if ($current === null) {
            return $candidate;
        }

        if ($current->getStatus() === NodeStatus::UP
            && $candidate->getStatus() !== NodeStatus::UP) {
            return $current;
        }

        return $candidate;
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
     * Sentinel replies are flat lists of alternating keys and values:
     *   ['name', 'mymaster', 'ip', '127.0.0.1', 'port', '6379', ...].
     *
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

    private static function statusFromFlags(string $flags): NodeStatus
    {
        foreach (explode(',', $flags) as $token) {
            if (in_array($token, ['s_down', 'o_down', 'disconnected'], true)) {
                return NodeStatus::DOWN;
            }
        }

        return NodeStatus::UP;
    }
}
