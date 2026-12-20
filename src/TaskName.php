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
            return self::masked(trim($matches[1], " '\""));
        }

        return trim($command) !== '' ? self::masked(trim($command)) : 'closure:'.md5($event->expression.$event->getSummaryForDisplay());
    }

    /**
     * A command line used as a name is sent to the service and shown in alerts, so what looks
     * like a password or token in it is left out. A task's own description is sent as written.
     */
    private static function masked(string $command): string
    {
        $patterns = [
            // user:password@ in an address
            '#(://)[^/\s:@]+:[^/\s@]+(?=@)#' => '$1***',
            // PASSWORD=x, --token=x, --api-key x
            '/((?:password|passwd|secret|token|api[-_]?key)(?:=|\s+)["\']?)[^\s"\']+/i' => '$1***',
            '/(Bearer\s+)[^\s"\']+/' => '$1***',
        ];

        // mysql's -pSECRET; elsewhere -p is usually a port or a flag
        if (preg_match('/mysql|mariadb/i', $command) === 1) {
            $patterns['/(\s-p)[^\s"\']+/'] = '$1***';
        }

        return (string) preg_replace(array_keys($patterns), array_values($patterns), $command);
    }
}
