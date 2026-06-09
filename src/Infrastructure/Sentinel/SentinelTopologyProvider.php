<?php

declare(strict_types=1);

namespace App\Infrastructure\Sentinel;

use App\Application\Topology\ClusterTopologyProvider;
use App\Domain\ClusterTopology;
use App\Domain\NodeStatus;
use App\Domain\RedisNode;
use App\Domain\SentinelNode;
use App\Infrastructure\Redis\RedisAddress;
use Predis\Client;

/**
 * Queries a Redis Sentinel quorum to build the current cluster topology.
 *
 * The first Sentinel that accepts a TCP connection is used; the others act as
 * fallbacks. Replicas and sentinels are deduplicated by host:port to avoid
 * showing stale entries that Sentinel briefly keeps after a node restart.
 */
final class SentinelTopologyProvider implements ClusterTopologyProvider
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

    public function getCurrentTopology(): ClusterTopology
    {
        [$client, $connectedAddress] = SentinelConnector::connect($this->sentinelAddresses, $this->connectTimeoutSeconds);

        try {
            $primary = $this->fetchPrimary($client);
            $replicas = $this->fetchReplicas($client, $primary);
            $sentinels = $this->fetchSentinels($client, $connectedAddress);
        } finally {
            $client->disconnect();
        }

        return new ClusterTopology($primary, $replicas, $sentinels);
    }

    private function fetchPrimary(Client $client): ?RedisNode
    {
        $raw = SentinelProtocol::safeExecuteRaw($client, ['SENTINEL', 'MASTER', $this->masterName]);
        if (!is_array($raw) || $raw === []) {
            return null;
        }

        $info = SentinelProtocol::flatToAssoc($raw);
        $host = $info['ip'] ?? '';
        $port = isset($info['port']) ? (int) $info['port'] : 0;
        if ($host === '' || $port <= 0) {
            return null;
        }

        return RedisNode::primary(
            id: $host.':'.$port,
            host: $host,
            port: $port,
            status: SentinelProtocol::statusFromFlags($info['flags'] ?? ''),
        );
    }

    /** @return list<RedisNode> */
    private function fetchReplicas(Client $client, ?RedisNode $primary): array
    {
        $raw = SentinelProtocol::safeExecuteRaw($client, ['SENTINEL', 'REPLICAS', $this->masterName]);
        if (!is_array($raw)) {
            return [];
        }

        $primaryAddress = $primary !== null ? $primary->getHost().':'.$primary->getPort() : null;

        /** @var array<string, RedisNode> $deduped keyed by host:port */
        $deduped = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $info = SentinelProtocol::flatToAssoc($entry);
            $host = $info['ip'] ?? '';
            $port = isset($info['port']) ? (int) $info['port'] : 0;
            if ($host === '' || $port <= 0) {
                continue;
            }

            $address = $host.':'.$port;
            // Sentinel briefly lists the freshly promoted node as both master and replica.
            if ($address === $primaryAddress) {
                continue;
            }

            $candidate = RedisNode::replica(
                id: $address,
                host: $host,
                port: $port,
                status: SentinelProtocol::statusFromFlags($info['flags'] ?? ''),
            );

            $deduped[$address] = self::pickFreshest($deduped[$address] ?? null, $candidate);
        }

        return array_values(
            array_filter($deduped, static fn (RedisNode $n) => $n->getStatus() === NodeStatus::UP),
        );
    }

    /** @return list<SentinelNode> */
    private function fetchSentinels(Client $client, RedisAddress $connectedAddress): array
    {
        $connectedKey = $connectedAddress->asString();

        /** @var array<string, SentinelNode> $deduped keyed by host:port */
        $deduped = [
            $connectedKey => SentinelNode::create(
                id: $connectedKey,
                host: $connectedAddress->host,
                port: $connectedAddress->port,
                status: NodeStatus::UP,
            ),
        ];

        $raw = SentinelProtocol::safeExecuteRaw($client, ['SENTINEL', 'SENTINELS', $this->masterName]);
        if (!is_array($raw)) {
            return array_values($deduped);
        }

        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $info = SentinelProtocol::flatToAssoc($entry);
            $host = $info['ip'] ?? '';
            $port = isset($info['port']) ? (int) $info['port'] : 0;
            if ($host === '' || $port <= 0) {
                continue;
            }

            $address = $host.':'.$port;
            if (isset($deduped[$address]) && $deduped[$address]->getStatus() === NodeStatus::UP) {
                continue;
            }

            $deduped[$address] = SentinelNode::create(
                id: $address,
                host: $host,
                port: $port,
                status: SentinelProtocol::statusFromFlags($info['flags'] ?? ''),
            );
        }

        return array_values($deduped);
    }

    private static function pickFreshest(?RedisNode $current, RedisNode $candidate): RedisNode
    {
        if ($current === null) {
            return $candidate;
        }
        if ($current->getStatus() === NodeStatus::UP && $candidate->getStatus() !== NodeStatus::UP) {
            return $current;
        }

        return $candidate;
    }
}
