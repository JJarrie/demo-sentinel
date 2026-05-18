<?php

declare(strict_types=1);

namespace App\Infrastructure\SentinelDemo;

use App\Application\SentinelDemo\GetClusterTopology\ClusterTopologyProvider;
use App\Domain\SentinelDemo\ClusterTopology;
use App\Domain\SentinelDemo\RedisNode;
use App\Domain\SentinelDemo\SentinelNode;

final class InMemoryClusterTopologyProvider implements ClusterTopologyProvider
{
    public function getCurrentTopology(): ClusterTopology
    {
        return new ClusterTopology(
            primary: RedisNode::primary('primary-1', 'redis-primary', 6379),
            replicas: [
                RedisNode::replica('replica-1', 'redis-replica-1', 6379),
                RedisNode::replica('replica-2', 'redis-replica-2', 6379),
            ],
            sentinels: [
                SentinelNode::create('sentinel-1', 'sentinel-1', 26379),
                SentinelNode::create('sentinel-2', 'sentinel-2', 26380),
                SentinelNode::create('sentinel-3', 'sentinel-3', 26381),
            ],
        );
    }
}
