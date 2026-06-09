<?php

declare(strict_types=1);

namespace App\Application\Topology;

final readonly class GetTopologyHandler
{
    public function __construct(
        private ClusterTopologyProvider $topologyProvider,
    ) {
    }

    public function __invoke(GetTopologyQuery $query): GetTopologyResponse
    {
        return GetTopologyResponse::fromTopology($this->topologyProvider->getCurrentTopology());
    }
}
