<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Enum\ConfigurationEnum;
use App\Enum\RoleEnum;
use App\Tests\ApiTestCase;
use App\Tests\Factory\ConfigurationFactory;
use App\Tests\Factory\UserFactory;
use Symfony\Component\HttpFoundation\Response;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// /api/metrics requires ROLE_ADMIN in this fork (config/packages/security.yaml; the public metrics
// are /metrics, see tests/App/PrometheusMetricsTest.php), so these run as an admin.
class MetricsTest extends ApiTestCase
{
    use Factories;
    use ResetDatabase;

    public function test_can_see_metrics(): void
    {
        // Arrange
        $admin = UserFactory::createOne(['roles' => [RoleEnum::ROLE_ADMIN]]);
        $configurationMetrics = ConfigurationFactory::find(['label' => ConfigurationEnum::ENABLE_METRICS]);
        $configurationMetrics->setValue('1');
        \Zenstruck\Foundry\Persistence\save($configurationMetrics);
        \Zenstruck\Foundry\Persistence\refresh($configurationMetrics);

        // Act
        $this->createClientWithCredentials($admin)->request('GET', '/api/metrics');

        // Assert
        $this->assertResponseIsSuccessful();
    }

    public function test_cant_see_metrics_if_not_enabled(): void
    {
        // Arrange
        $admin = UserFactory::createOne(['roles' => [RoleEnum::ROLE_ADMIN]]);
        $configurationMetrics = ConfigurationFactory::find(['label' => ConfigurationEnum::ENABLE_METRICS]);
        $configurationMetrics->setValue('test');
        \Zenstruck\Foundry\Persistence\save($configurationMetrics);
        \Zenstruck\Foundry\Persistence\refresh($configurationMetrics);

        // Act
        $this->createClientWithCredentials($admin)->request('GET', '/api/metrics');

        // Assert
        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }
}
