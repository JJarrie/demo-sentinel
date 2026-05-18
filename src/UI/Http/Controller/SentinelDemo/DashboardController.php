<?php

declare(strict_types=1);

namespace App\UI\Http\Controller\SentinelDemo;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route(
        path: '/',
        name: 'sentinel_demo_dashboard',
        methods: ['GET'],
    )]
    public function __invoke(): Response
    {
        return $this->render('sentinel_demo/dashboard.html.twig');
    }
}
