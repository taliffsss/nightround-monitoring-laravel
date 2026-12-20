<?php

namespace Nightround\MonitoringClient\Tests;

use Nightround\MonitoringClient\MonitoringClientServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected string $cachePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cachePath = (string) tempnam(sys_get_temp_dir(), 'pings');
        unlink($this->cachePath);

        config([
            'monitoring-client.url' => 'https://monitoring.test',
            'monitoring-client.token' => '1|token',
            'monitoring-client.monitor_id' => 42,
            'monitoring-client.cache_path' => $this->cachePath,
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->cachePath);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [MonitoringClientServiceProvider::class];
    }
}
