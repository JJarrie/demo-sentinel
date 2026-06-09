<?php

declare(strict_types=1);

namespace App\Infrastructure\Redis;

final class RedisInfoParser
{
    /**
     * Parses the key:value pairs returned by Redis INFO commands.
     *
     * @return array<string, string>
     */
    public static function parse(string $raw): array
    {
        $result = [];
        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $colon = strpos($line, ':');
            if ($colon === false) {
                continue;
            }
            $result[substr($line, 0, $colon)] = substr($line, $colon + 1);
        }

        return $result;
    }
}
