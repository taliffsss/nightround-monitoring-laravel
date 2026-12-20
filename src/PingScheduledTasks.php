<?php

namespace Nightround\MonitoringClient;

use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Pings Monitoring when a scheduled task starts, finishes or fails. A ping that
 * can't be delivered never breaks the task itself.
 */
class PingScheduledTasks
{
    public function __construct(private PingUrls $urls) {}

    public function handle(ScheduledTaskStarting|ScheduledTaskFinished|ScheduledTaskFailed|ScheduledBackgroundTaskFinished $event): void
    {
        // A background task has only started when Laravel calls it finished. Its result comes
        // with ScheduledBackgroundTaskFinished.
        if ($event instanceof ScheduledTaskFinished && $event->task->runInBackground) {
            return;
        }

        $url = $this->urls->for(TaskName::for($event->task));

        if ($url === null) {
            return;
        }

        [$target, $message] = match (true) {
            $event instanceof ScheduledTaskStarting => ["{$url}/start", null],
            $event instanceof ScheduledTaskFailed => ["{$url}/fail", $event->exception->getMessage()],
            $event->task->exitCode !== null && $event->task->exitCode !== 0 => ["{$url}/fail", "Exit code {$event->task->exitCode}"],
            default => [$url, null],
        };

        try {
            Http::timeout(5)->retry(2, 200, throw: false)->post($target, $message !== null ? ['message' => mb_substr($message, 0, 250)] : []);
        } catch (Throwable) {
            // Monitoring being unreachable must not fail the customer's task.
        }
    }
}
