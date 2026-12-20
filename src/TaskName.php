<?php

namespace Nightround\MonitoringClient;

use Illuminate\Console\Scheduling\Event;

/**
 * The name a scheduled event is registered under: its description, or the
 * artisan command without the PHP binary in front.
 */
final class TaskName
{
    public static function for(Event $event): string
    {
        // the API takes names of up to 255 characters
        return mb_substr(self::full($event), 0, 255);
    }

    private static function full(Event $event): string
    {
        if (is_string($event->description) && $event->description !== '') {
            return $event->description;
        }

        $command = (string) $event->command;

        if (preg_match("/artisan['\"]?\\s+(.+)$/", $command, $matches) === 1) {
            return trim($matches[1], " '\"");
        }

        return trim($command) !== '' ? trim($command) : 'closure:'.md5($event->expression.$event->getSummaryForDisplay());
    }
}
