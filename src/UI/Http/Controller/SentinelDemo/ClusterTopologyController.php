<?php

declare(strict_types=1);

namespace App\UI\Http\Controller\SentinelDemo;

use App\Application\SentinelDemo\GetClusterTopology\GetClusterTopologyHandler;
use App\Application\SentinelDemo\GetClusterTopology\GetClusterTopologyQuery;
use App\Application\SentinelDemo\GetClusterTopology\GetClusterTopologyResponse;
use App\Domain\SentinelDemo\RedisNode;
use App\Domain\SentinelDemo\SentinelNode;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final readonly class ClusterTopologyController
{
    public function __construct(
        private GetClusterTopologyHandler $handler,
    ) {
    }

    #[Route(
        path: '/api/cluster/topology',
        name: 'api_cluster_topology_get',
        methods: ['GET'],
    )]
    public function __invoke(): JsonResponse
    {
        try {
            $response = ($this->handler)(new GetClusterTopologyQuery());

            return new JsonResponse(['data' => self::serialize($response)]);
        } catch (\Throwable $e) {
            return new JsonResponse(
                ['error' => $e->getMessage()],
                JsonResponse::HTTP_SERVICE_UNAVAILABLE,
            );
        }
    }

    /**
     * @return array{
     *     primary: array{id: string, role: string, host: string, port: int, status: string}|null,
     *     replicas: list<array{id: string, role: string, host: string, port: int, status: string}>,
     *     sentinels: list<array{id: string, host: string, port: int, status: string}>,
     *     lastFailoverAt: string|null,
     * }
     */
    private static function serialize(GetClusterTopologyResponse $response): array
    {
        return [
            'primary' => $response->primary !== null ? self::serializeRedisNode($response->primary) : null,
            'replicas' => array_map(self::serializeRedisNode(...), $response->replicas),
            'sentinels' => array_map(self::serializeSentinelNode(...), $response->sentinels),
            'lastFailoverAt' => $response->lastFailoverAt?->format(\DateTimeInterface::ATOM),
        ];
    }

    /**
     * @return array{id: string, role: string, host: string, port: int, status: string}
     */
    private static function serializeRedisNode(RedisNode $node): array
    {
        return [
            'id' => $node->getId(),
            'role' => $node->getRole()->value,
            'host' => $node->getHost(),
            'port' => $node->getPort(),
            'status' => $node->getStatus()->value,
        ];
    }

    /**
     * @return array{id: string, host: string, port: int, status: string}
     */
    private static function serializeSentinelNode(SentinelNode $node): array
    {
        return [
            'id' => $node->getId(),
            'host' => $node->getHost(),
            'port' => $node->getPort(),
            'status' => $node->getStatus()->value,
        ];
    }
}
