<?php

declare(strict_types=1);

namespace App\Infrastructure\Sentinel;

use App\Infrastructure\Redis\RedisAddress;
use App\Infrastructure\Redis\RedisClientFactory;
use Predis\Client;

final class SentinelConnector
{
    /**
     * Tries each address in order and returns the first that accepts a TCP
     * connection, along with the matching address.
     *
     * @param list<RedisAddress> $addresses
     *
     * @return array{0: Client, 1: RedisAddress}
     *
     * @throws SentinelUnreachableException when none of the addresses respond
     */
    public static function connect(array $addresses, float $timeoutSeconds): array
    {
        $lastError = null;
        foreach ($addresses as $address) {
            $client = RedisClientFactory::make($address->host, $address->port, $timeoutSeconds);
            try {
                $client->connect();

                return [$client, $address];
            } catch (\Throwable $e) {
                $lastError = $e;
            }
        }

        throw SentinelUnreachableException::forAddresses($addresses, $lastError);
    }
}
