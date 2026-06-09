<?php

declare(strict_types=1);

namespace App\Infrastructure\Redis;

use Predis\Client;

final class RedisClientFactory
{
    public static function make(string $host, int $port, float $timeoutSeconds): Client
    {
        return new Client([
            'scheme' => 'tcp',
            'host' => $host,
            'port' => $port,
            'timeout' => $timeoutSeconds,
            'read_write_timeout' => $timeoutSeconds,
        ]);
    }
}
