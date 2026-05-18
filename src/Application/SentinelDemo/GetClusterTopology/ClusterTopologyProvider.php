<?php

declare(strict_types=1);

namespace App\Application\SentinelDemo\GetClusterTopology;

use App\Domain\SentinelDemo\ClusterTopology;

interface ClusterTopologyProvider
{
    public function getCurrentTopology(): ClusterTopology;
}
