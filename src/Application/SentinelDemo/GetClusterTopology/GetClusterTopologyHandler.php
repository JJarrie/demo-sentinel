<?php

declare(strict_types=1);

namespace App\Application\SentinelDemo\GetClusterTopology;

final readonly class GetClusterTopologyHandler
{
    public function __construct(
        private ClusterTopologyProvider $topologyProvider,
    ) {
    }

    public function __invoke(GetClusterTopologyQuery $query): GetClusterTopologyResponse
    {
        return GetClusterTopologyResponse::fromTopology(
            $this->topologyProvider->getCurrentTopology(),
        );
    }
}
