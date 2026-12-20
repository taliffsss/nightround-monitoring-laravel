<?php

namespace Nightround\MonitoringClient\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Nightround\MonitoringClient\PingUrls;
use Nightround\MonitoringClient\TaskName;

/**
 * Run on every deploy: registers the app's schedule so missed or failed runs alert.
 */
class SyncSchedule extends Command
{
    protected $signature = 'monitoring:sync-schedule';

    protected $description = 'Register this app\'s scheduled tasks with Monitoring';

    public function handle(Schedule $schedule): int
    {
        $url = rtrim((string) config('monitoring-client.url'), '/');
        $monitorId = config('monitoring-client.monitor_id');

        if ($url === '') {
            $this->components->error('MONITORING_URL is empty: remove it to use https://www.nightround.app, or set your own address.');

            return self::FAILURE;
        }

        if (! config('monitoring-client.token') || ! $monitorId) {
            $this->components->error('Set MONITORING_API_TOKEN and MONITORING_MONITOR_ID first.');

            return self::FAILURE;
        }

        $tasks = [];

        foreach ($schedule->events() as $event) {
            $tasks[TaskName::for($event)] = [
                'name' => TaskName::for($event),
                'cron_expression' => $event->expression,
                'grace_minutes' => (int) config('monitoring-client.grace_minutes'),
            ];
        }

        try {
            $response = Http::withToken((string) config('monitoring-client.token'))
                ->acceptJson()
                ->timeout(15)
                ->put("{$url}/api/v1/monitors/{$monitorId}/scheduled-tasks", ['tasks' => array_values($tasks)]);
        } catch (ConnectionException $exception) {
            $this->components->error("Could not reach {$url}: {$exception->getMessage()}");

            return self::FAILURE;
        }

        if (! $response->successful()) {
            $this->components->error("Monitoring answered {$response->status()}: ".$response->body());

            return self::FAILURE;
        }

        $urls = [];

        foreach ((array) $response->json('data', []) as $task) {
            if (is_array($task) && is_string($task['name'] ?? null) && is_string($task['ping_url'] ?? null)) {
                $urls[$task['name']] = $task['ping_url'];
            }
        }

        (new PingUrls((string) config('monitoring-client.cache_path')))->save($urls);

        $this->components->info(count($urls)." scheduled tasks registered with {$url}.");

        return self::SUCCESS;
    }
}
