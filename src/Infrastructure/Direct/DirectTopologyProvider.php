<?php

declare(strict_types=1);

namespace App\Infrastructure\Direct;

use App\Application\Topology\ClusterTopologyProvider;
use App\Domain\ClusterTopology;
use App\Domain\RedisNode;
use App\Infrastructure\Redis\RedisAddress;
use App\Infrastructure\Redis\RedisClientFactory;
use App\Infrastructure\Redis\RedisInfoParser;

/**
 * Discovers cluster topology by directly probing each known Redis node with
 * INFO replication. Used as fallback when no Sentinel is reachable yet (early
 * stages of the demo where only Redis nodes are running).
 */
final class DirectTopologyProvider implements ClusterTopologyProvider
{
    /** @var list<RedisAddress> */
    private readonly array $nodeAddresses;

    public function __construct(
        string $nodeAddresses,
        private readonly float $connectTimeoutSeconds = 0.5,
    ) {
        $this->nodeAddresses = RedisAddress::listFromString($nodeAddresses);
    }

    public function getCurrentTopology(): ClusterTopology
    {
        $primary = null;
        $replicas = [];

        foreach ($this->nodeAddresses as $address) {
            $client = RedisClientFactory::make($address->host, $address->port, $this->connectTimeoutSeconds);
            try {
                $client->connect();
                $info = RedisInfoParser::parse((string) $client->executeRaw(['INFO', 'replication']));
                $nodeId = $address->asString();

                match ($info['role'] ?? '') {
                    'master' => $primary = RedisNode::primary(id: $nodeId, host: $address->host, port: $address->port),
                    'slave'  => $replicas[] = RedisNode::replica(id: $nodeId, host: $address->host, port: $address->port),
                    default  => null,
                };
            } catch (\Throwable) {
                // Node not yet started — simply omit it from the topology.
            } finally {
                try {
                    $client->disconnect();
                } catch (\Throwable) {
                }
            }
        }

        return new ClusterTopology($primary, $replicas, []);
    }
}
