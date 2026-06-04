<?php

declare(strict_types=1);

namespace App\Infrastructure\SentinelDemo;

use App\Application\SentinelDemo\GetClusterTopology\ClusterTopologyProvider;
use App\Domain\SentinelDemo\ClusterTopology;

/**
 * Tries Sentinel first; falls back to direct node probing when no Sentinel is
 * reachable. This allows the demo topology page to work at every stage of the
 * cluster bring-up (primary only, replicas added, sentinels last).
 */
final class ResilientClusterTopologyProvider implements ClusterTopologyProvider
{
    public function __construct(
        private readonly SentinelClusterTopologyProvider $sentinel,
        private readonly DirectClusterTopologyProvider $direct,
    ) {
    }

    public function getCurrentTopology(): ClusterTopology
    {
        try {
            return $this->sentinel->getCurrentTopology();
        } catch (SentinelUnreachableException) {
            return $this->direct->getCurrentTopology();
        }
    }
}
