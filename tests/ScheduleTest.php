<?php

namespace Nightround\MonitoringClient\Tests;

use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Nightround\MonitoringClient\PingUrls;
use Nightround\MonitoringClient\TaskName;
use RuntimeException;

final class ScheduleTest extends TestCase
{
    private function task(string $command): Event
    {
        return $this->app->make(Schedule::class)->command($command)->dailyAt('02:00');
    }

    /** @return list<string> */
    private function pings(): array
    {
        return Http::recorded()->map(fn (array $pair): string => trim($pair[0]->url().' '.($pair[0]['message'] ?? '')))->values()->all();
    }

    public function test_it_registers_the_schedule_and_keeps_the_ping_urls(): void
    {
        $this->task('backup:run');
        Http::fake(['https://monitoring.test/api/v1/monitors/42/scheduled-tasks' => Http::response(['data' => [
            ['name' => 'backup:run', 'ping_url' => 'https://monitoring.test/ping/aaa'],
        ]])]);

        $this->artisan('monitoring:sync-schedule')->expectsOutputToContain('1 scheduled tasks registered')->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && $request->hasHeader('Authorization', 'Bearer 1|token')
            && $request['tasks'] === [['name' => 'backup:run', 'cron_expression' => '0 2 * * *', 'grace_minutes' => 5]]);
        $this->assertSame('https://monitoring.test/ping/aaa', (new PingUrls($this->cachePath))->for('backup:run'));
    }

    public function test_it_fails_the_deploy_step_with_a_message_when_the_server_cannot_be_reached(): void
    {
        Http::fake(fn () => throw new ConnectionException('Could not resolve host'));

        $this->artisan('monitoring:sync-schedule')->expectsOutputToContain('Could not reach')->assertFailed();
    }

    public function test_it_shortens_a_name_the_api_would_refuse(): void
    {
        $task = $this->task('backup:run')->description(str_repeat('a', 300));

        $this->assertSame(255, mb_strlen(TaskName::for($task)));
    }

    public function test_it_pings_when_a_task_starts_finishes_and_fails(): void
    {
        Http::fake();
        $task = $this->task('backup:run');
        (new PingUrls($this->cachePath))->save(['backup:run' => 'https://monitoring.test/ping/aaa']);

        event(new ScheduledTaskStarting($task));
        $task->exitCode = 0;
        event(new ScheduledTaskFinished($task, 1.2));
        event(new ScheduledTaskFailed($task, new RuntimeException('Disk full')));

        $this->assertSame([
            'https://monitoring.test/ping/aaa/start',
            'https://monitoring.test/ping/aaa',
            'https://monitoring.test/ping/aaa/fail Disk full',
        ], $this->pings());
    }

    public function test_it_waits_for_a_background_task_to_really_end(): void
    {
        Http::fake();
        $task = $this->task('backup:run')->runInBackground();
        (new PingUrls($this->cachePath))->save(['backup:run' => 'https://monitoring.test/ping/aaa']);

        event(new ScheduledTaskStarting($task));
        // Laravel says "finished" as soon as it has started the process
        event(new ScheduledTaskFinished($task, 0.1));
        $this->assertSame(['https://monitoring.test/ping/aaa/start'], $this->pings());

        $task->exitCode = 0;
        event(new ScheduledBackgroundTaskFinished($task));
        $task->exitCode = 2;
        event(new ScheduledBackgroundTaskFinished($task));

        $this->assertSame([
            'https://monitoring.test/ping/aaa/start',
            'https://monitoring.test/ping/aaa',
            'https://monitoring.test/ping/aaa/fail Exit code 2',
        ], $this->pings());
    }

    public function test_it_never_breaks_a_task_when_the_ping_cannot_be_sent(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));
        $task = $this->task('backup:run');
        (new PingUrls($this->cachePath))->save(['backup:run' => 'https://monitoring.test/ping/aaa']);

        event(new ScheduledTaskStarting($task));

        $this->addToAssertionCount(1);
    }
}
