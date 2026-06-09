<?php

declare(strict_types=1);

namespace App\Controller;

use App\Application\Promotion\PromoteReplicaCommand;
use App\Application\Promotion\PromoteReplicaHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final readonly class PromoteReplicaController
{
    public function __construct(private PromoteReplicaHandler $handler)
    {
    }

    #[Route(path: '/api/cluster/promote', name: 'api_cluster_promote', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        /** @var array{host?: string, port?: int}|null $body */
        $body = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $host = $body['host'] ?? '';
        $port = isset($body['port']) ? (int) $body['port'] : 0;

        if ($host === '' || $port <= 0) {
            return new JsonResponse(['error' => 'host and port are required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            ($this->handler)(new PromoteReplicaCommand($host, $port));

            return new JsonResponse(['data' => ['success' => true]]);
        } catch (\Throwable $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_SERVICE_UNAVAILABLE);
        }
    }
}
