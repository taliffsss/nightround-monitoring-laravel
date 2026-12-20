<?php

namespace Nightround\MonitoringClient;

use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Nightround\MonitoringClient\Commands\SyncSchedule;

class MonitoringClientServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/monitoring-client.php', 'monitoring-client');

        $this->app->bind(PingUrls::class, fn () => new PingUrls((string) config('monitoring-client.cache_path')));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/monitoring-client.php' => config_path('monitoring-client.php')], 'monitoring-client-config');

        if ($this->app->runningInConsole()) {
            $this->commands([SyncSchedule::class]);
        }

        Event::listen([ScheduledTaskStarting::class, ScheduledTaskFinished::class, ScheduledTaskFailed::class, ScheduledBackgroundTaskFinished::class], PingScheduledTasks::class);
    }
}
