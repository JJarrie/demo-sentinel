<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Topology;

use App\Application\Topology\ClusterTopologyProvider;
use App\Application\Topology\GetTopologyHandler;
use App\Application\Topology\GetTopologyQuery;
use App\Domain\ClusterTopology;
use App\Domain\NodeRole;
use App\Domain\NodeStatus;
use App\Domain\RedisNode;
use App\Domain\SentinelNode;
use PHPUnit\Framework\TestCase;

final class GetTopologyHandlerTest extends TestCase
{
    public function testItReturnsTopologyProvidedByThePort(): void
    {
        $primary = RedisNode::primary('primary-1', 'redis-primary', 6379);
        $replicas = [
            RedisNode::replica('replica-1', 'redis-replica-1', 6379),
            RedisNode::replica('replica-2', 'redis-replica-2', 6379),
        ];
        $sentinels = [
            SentinelNode::create('sentinel-1', 'sentinel-1', 26379),
            SentinelNode::create('sentinel-2', 'sentinel-2', 26380),
            SentinelNode::create('sentinel-3', 'sentinel-3', 26381),
        ];

        $topology = new ClusterTopology($primary, $replicas, $sentinels);
        $handler = new GetTopologyHandler(new StubTopologyProvider($topology));

        $response = $handler(new GetTopologyQuery());

        self::assertNotNull($response->primary);
        self::assertSame('primary-1', $response->primary->getId());
        self::assertSame(NodeRole::PRIMARY, $response->primary->getRole());
        self::assertSame(NodeStatus::UP, $response->primary->getStatus());
        self::assertCount(2, $response->replicas);
        self::assertCount(3, $response->sentinels);
        self::assertNull($response->lastFailoverAt);
    }

    public function testItExposesAbsenceOfPrimary(): void
    {
        $handler = new GetTopologyHandler(
            new StubTopologyProvider(new ClusterTopology(null, [], [])),
        );

        $response = $handler(new GetTopologyQuery());

        self::assertNull($response->primary);
        self::assertSame([], $response->replicas);
        self::assertSame([], $response->sentinels);
    }
}

final readonly class StubTopologyProvider implements ClusterTopologyProvider
{
    public function __construct(private ClusterTopology $topology)
    {
    }

    public function getCurrentTopology(): ClusterTopology
    {
        return $this->topology;
    }
}
