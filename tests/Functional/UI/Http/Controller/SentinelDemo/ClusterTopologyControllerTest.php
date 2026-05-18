<?php

declare(strict_types=1);

namespace App\Tests\Functional\UI\Http\Controller\SentinelDemo;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class ClusterTopologyControllerTest extends WebTestCase
{
    public function testItReturnsTheStubbedTopology(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/cluster/topology');

        $response = $client->getResponse();
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertStringContainsString(
            'application/json',
            (string) $response->headers->get('Content-Type'),
        );

        $payload = json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertIsArray($payload);
        self::assertArrayHasKey('data', $payload);

        $data = $payload['data'];
        self::assertIsArray($data);
        self::assertArrayHasKey('primary', $data);
        self::assertArrayHasKey('replicas', $data);
        self::assertArrayHasKey('sentinels', $data);

        self::assertIsArray($data['primary']);
        self::assertSame('primary', $data['primary']['role']);
        self::assertSame('up', $data['primary']['status']);

        self::assertCount(2, $data['replicas']);
        self::assertCount(3, $data['sentinels']);

        foreach ($data['replicas'] as $replica) {
            self::assertSame('replica', $replica['role']);
        }
    }
}
