<?php

declare(strict_types=1);

namespace App\Tests\App;

use App\Tests\AppTestCase;
use App\Tests\Factory\UserFactory;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class PrometheusMetricsTest extends AppTestCase
{
    use Factories;
    use ResetDatabase;

    public function test_metrics_are_public_and_use_prometheus_exposition_format(): void
    {
        // The client first: creating the user boots the kernel, and createClient() refuses a booted one.
        $client = static::createClient();
        UserFactory::createOne(['username' => 'privateInventoryUser']);
        $client->request(Request::METHOD_GET, '/metrics');
        $content = $client->getResponse()->getContent();

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'text/plain; version=0.0.4; charset=utf-8');
        $this->assertStringContainsString("homelab_inventory_up 1\n", $content);
        $this->assertStringContainsString('# TYPE homelab_inventory_items gauge', $content);
        $this->assertStringNotContainsString('privateInventoryUser', $content);
    }

    public function test_legacy_metrics_api_requires_admin_access(): void
    {
        $client = static::createClient();
        $client->request(Request::METHOD_GET, '/api/metrics');

        $this->assertResponseStatusCodeSame(401);
    }
}
