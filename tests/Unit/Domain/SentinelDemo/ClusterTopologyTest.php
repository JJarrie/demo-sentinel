<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\SentinelDemo;

use App\Domain\SentinelDemo\ClusterTopology;
use App\Domain\SentinelDemo\NodeRole;
use App\Domain\SentinelDemo\NodeStatus;
use App\Domain\SentinelDemo\RedisNode;
use App\Domain\SentinelDemo\SentinelNode;
use PHPUnit\Framework\TestCase;

final class ClusterTopologyTest extends TestCase
{
    public function testItExposesItsState(): void
    {
        $primary = RedisNode::primary('primary-1', 'redis-primary', 6379);
        $replicas = [
            RedisNode::replica('replica-1', 'redis-replica-1', 6379),
            RedisNode::replica('replica-2', 'redis-replica-2', 6379),
        ];
        $sentinels = [
            SentinelNode::create('sentinel-1', 'sentinel-1', 26379),
        ];

        $topology = new ClusterTopology($primary, $replicas, $sentinels);

        self::assertTrue($topology->hasPrimary());
        self::assertSame($primary, $topology->getPrimary());
        self::assertSame($replicas, $topology->getReplicas());
        self::assertSame($sentinels, $topology->getSentinels());
        self::assertSame(['replica-1', 'replica-2'], $topology->getReplicaIds());
    }

    public function testItReportsAbsenceOfPrimary(): void
    {
        $topology = new ClusterTopology(null, [], []);

        self::assertFalse($topology->hasPrimary());
        self::assertNull($topology->getPrimary());
        self::assertSame([], $topology->getReplicaIds());
    }

    public function testRedisNodeFactoriesProduceConsistentRoles(): void
    {
        self::assertSame(
            NodeRole::PRIMARY,
            RedisNode::primary('p', 'h', 1)->getRole(),
        );
        self::assertSame(
            NodeRole::REPLICA,
            RedisNode::replica('r', 'h', 1)->getRole(),
        );
        self::assertSame(
            NodeStatus::UP,
            RedisNode::primary('p', 'h', 1)->getStatus(),
        );
    }
}
