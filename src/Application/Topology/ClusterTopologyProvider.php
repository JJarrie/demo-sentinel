<?php

declare(strict_types=1);

namespace App\Application\Topology;

use App\Domain\ClusterTopology;

interface ClusterTopologyProvider
{
    public function getCurrentTopology(): ClusterTopology;
}
