<?php

declare(strict_types=1);

namespace App\Infrastructure\SentinelDemo;

use App\Application\SentinelDemo\GetClusterTopology\ClusterTopologyProvider;
use App\Domain\SentinelDemo\ClusterTopology;
use App\Domain\SentinelDemo\RedisNode;
use Predis\Client;

/**
 * Discovers cluster topology by directly probing each known Redis node with
 * INFO replication. Used as fallback when no Sentinel is reachable yet (early
 * stages of the demo where only Redis nodes are running).
 */
final class DirectClusterTopologyProvider implements ClusterTopologyProvider
{
    /** @var list<SentinelAddress> */
    private readonly array $nodeAddresses;

    public function __construct(
        string $nodeAddresses,
        private readonly float $connectTimeoutSeconds = 0.5,
    ) {
        $this->nodeAddresses = SentinelAddress::listFromString($nodeAddresses);
    }

    public function getCurrentTopology(): ClusterTopology
    {
        $primary = null;
        $replicas = [];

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
