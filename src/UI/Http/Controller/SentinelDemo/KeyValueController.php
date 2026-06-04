<?php

declare(strict_types=1);

namespace App\UI\Http\Controller\SentinelDemo;

use App\Application\SentinelDemo\GetKeyValue\GetKeyValueHandler;
use App\Application\SentinelDemo\GetKeyValue\GetKeyValueQuery;
use App\Application\SentinelDemo\SetKeyValue\SetKeyValueCommand;
use App\Application\SentinelDemo\SetKeyValue\SetKeyValueHandler;
use App\Domain\SentinelDemo\ReplicaValue;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final readonly class KeyValueController
{
    public function __construct(
        private GetKeyValueHandler $getHandler,
        private SetKeyValueHandler $setHandler,
    ) {
    }

    #[Route(
        path: '/api/cluster/key',
        name: 'api_cluster_key_get',
        methods: ['GET'],
    )]
    public function get(Request $request): JsonResponse
    {
        $key = $request->query->getString('key');
        if ($key === '') {
            return new JsonResponse(['error' => 'key parameter is required'], JsonResponse::HTTP_BAD_REQUEST);
        }

        try {
            $response = ($this->getHandler)(new GetKeyValueQuery($key));
        } catch (\Throwable $e) {
            return new JsonResponse(['error' => $e->getMessage()], JsonResponse::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse([
            'data' => [
                'key' => $response->key,
                'value' => $response->value,
                'exists' => $response->exists,
                'sourceSentinel' => $response->sourceSentinelId,
                'sourceNode' => $response->sourceNodeId,
                'sourceRole' => $response->sourceRole->value,
                'replicas' => array_map(
                    static fn (ReplicaValue $r) => [
                        'node' => $r->nodeId,
                        'value' => $r->value,
                        'synced' => $r->synced,
                    ],
                    $response->replicaValues,
                ),
            ],
        ]);
    }

    #[Route(
        path: '/api/cluster/key',
        name: 'api_cluster_key_set',
        methods: ['POST'],
    )]
    public function set(Request $request): JsonResponse
    {
        /** @var array{key?: string, value?: string}|null $body */
        $body = json_decode($request->getContent(), true);
        $key = $body['key'] ?? '';
        $value = $body['value'] ?? '';

        if ($key === '' || $value === '') {
            return new JsonResponse(['error' => 'key and value are required'], JsonResponse::HTTP_BAD_REQUEST);
        }

        try {
            ($this->setHandler)(new SetKeyValueCommand($key, $value));
        } catch (\Throwable $e) {
            return new JsonResponse(['error' => $e->getMessage()], JsonResponse::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse(['data' => ['success' => true]]);
    }
}
