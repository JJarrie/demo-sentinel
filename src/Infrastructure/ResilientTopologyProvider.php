<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Application\Topology\ClusterTopologyProvider;
use App\Domain\ClusterTopology;
use App\Infrastructure\Direct\DirectTopologyProvider;
use App\Infrastructure\Sentinel\SentinelTopologyProvider;
use App\Infrastructure\Sentinel\SentinelUnreachableException;

/**
 * Tries Sentinel first; falls back to direct node probing when no Sentinel is
 * reachable. This allows the demo to work at every stage of the cluster bring-up.
 */
final class ResilientTopologyProvider implements ClusterTopologyProvider
{
    public function __construct(
        private readonly SentinelTopologyProvider $sentinel,
        private readonly DirectTopologyProvider $direct,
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
