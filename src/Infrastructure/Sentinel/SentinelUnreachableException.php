<?php

declare(strict_types=1);

namespace App\Infrastructure\Sentinel;

use App\Infrastructure\Redis\RedisAddress;

final class SentinelUnreachableException extends \RuntimeException
{
    /** @param list<RedisAddress> $attemptedAddresses */
    public static function forAddresses(array $attemptedAddresses, ?\Throwable $previous = null): self
    {
        $rendered = implode(', ', array_map(static fn (RedisAddress $a): string => $a->asString(), $attemptedAddresses));

        return new self(
            sprintf('Unable to reach any Redis Sentinel among: %s.', $rendered),
            previous: $previous,
        );
    }
}
