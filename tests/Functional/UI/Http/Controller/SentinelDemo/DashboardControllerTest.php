<?php

declare(strict_types=1);

namespace App\Tests\Functional\UI\Http\Controller\SentinelDemo;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class DashboardControllerTest extends WebTestCase
{
    public function testItRendersTheDashboardWithTheStimulusHooks(): void
    {
        $client = self::createClient();

        $crawler = $client->request('GET', '/');

        self::assertSame(Response::HTTP_OK, $client->getResponse()->getStatusCode());

        $main = $crawler->filter('main.dashboard');
        self::assertCount(1, $main);
        self::assertSame('cluster-topology', $main->attr('data-controller'));
        self::assertSame(
            '/api/cluster/topology',
            $main->attr('data-cluster-topology-endpoint-value'),
        );
        self::assertCount(1, $crawler->filter('svg[data-cluster-topology-target="diagram"]'));
        self::assertCount(1, $crawler->filter('[data-cluster-topology-target="status"]'));
        self::assertCount(1, $crawler->filter('[data-cluster-topology-target="banner"]'));
    }
}
