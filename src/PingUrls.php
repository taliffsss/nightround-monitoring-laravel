<?php

namespace Nightround\MonitoringClient;

/**
 * Task name → ping URL, written by the sync command and read when tasks run.
 */
final class PingUrls
{
    public function __construct(private string $path) {}

    /**
     * @param  array<string, string>  $urls
     */
    public function save(array $urls): void
    {
        file_put_contents($this->path, (string) json_encode($urls, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function for(string $taskName): ?string
    {
        if (! is_file($this->path)) {
            return null;
        }

        $urls = json_decode((string) file_get_contents($this->path), true);

        return is_array($urls) && is_string($urls[$taskName] ?? null) ? $urls[$taskName] : null;
    }
}
