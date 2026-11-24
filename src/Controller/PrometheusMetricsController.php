<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PrometheusMetricsController extends AbstractController
{
    #[Route(path: '/metrics', name: 'app_prometheus_metrics', methods: ['GET'])]
    public function __invoke(Connection $connection): Response {
        $metrics = [
            '# HELP homelab_inventory_up Whether the Inventory application can serve metrics.',
            '# TYPE homelab_inventory_up gauge',
            'homelab_inventory_up 1',
            '# HELP homelab_inventory_collections Number of collections.',
            '# TYPE homelab_inventory_collections gauge',
            'homelab_inventory_collections ' . (int) $connection->fetchOne('SELECT COUNT(*) FROM koi_collection'),
            '# HELP homelab_inventory_items Number of catalog items.',
            '# TYPE homelab_inventory_items gauge',
            'homelab_inventory_items ' . (int) $connection->fetchOne('SELECT COUNT(*) FROM koi_item'),
            '# HELP homelab_inventory_tags Number of tags.',
            '# TYPE homelab_inventory_tags gauge',
            'homelab_inventory_tags ' . (int) $connection->fetchOne('SELECT COUNT(*) FROM koi_tag'),
            '# HELP homelab_inventory_users Number of registered users.',
            '# TYPE homelab_inventory_users gauge',
            'homelab_inventory_users ' . (int) $connection->fetchOne('SELECT COUNT(*) FROM koi_user'),
        ];

        return new Response(
            implode("\n", $metrics) . "\n",
            Response::HTTP_OK,
            [
                'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
                'Cache-Control' => 'no-store',
            ]
        );
    }
}
