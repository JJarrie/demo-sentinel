<?php

declare(strict_types=1);

namespace App\Infrastructure\Sentinel;

use App\Domain\NodeStatus;
use Predis\Client;

/**
 * Helpers for parsing Sentinel protocol responses.
 *
 * Sentinel replies to MASTER / REPLICAS / SENTINELS with flat key/value lists,
 * e.g. ['name', 'mymaster', 'ip', '127.0.0.1', 'port', '6379', ...].
 * Node health is encoded in a comma-separated "flags" field.
 */
final class SentinelProtocol
{
    /**
     * @param array<int|string, mixed> $pairs
     *
     * @return array<string, string>
     */
    public static function flatToAssoc(array $pairs): array
    {
        $values = array_values($pairs);
        $result = [];
        $count = count($values);
        for ($i = 0; $i + 1 < $count; $i += 2) {
            $result[(string) $values[$i]] = (string) $values[$i + 1];
        }

        return $result;
    }

    public static function statusFromFlags(string $flags): NodeStatus
    {
        foreach (explode(',', $flags) as $token) {
            if (in_array($token, ['s_down', 'o_down', 'disconnected'], true)) {
                return NodeStatus::DOWN;
            }
        }

        return NodeStatus::UP;
    }

    /** @param list<string> $command */
    public static function safeExecuteRaw(Client $client, array $command): mixed
    {
        try {
            return $client->executeRaw($command);
        } catch (\Throwable) {
            return null;
        }
    }
}
