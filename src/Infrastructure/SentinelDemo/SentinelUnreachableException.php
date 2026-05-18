<?php

declare(strict_types=1);

namespace App\Infrastructure\SentinelDemo;

final class SentinelUnreachableException extends \RuntimeException
{
    /**
     * @param list<SentinelAddress> $attemptedAddresses
     */
    public static function forAddresses(array $attemptedAddresses, ?\Throwable $previous = null): self
    {
        $rendered = implode(', ', array_map(
            static fn (SentinelAddress $address): string => $address->asString(),
            $attemptedAddresses,
        ));

        return new self(
            sprintf('Unable to reach any Redis Sentinel among: %s.', $rendered),
            previous: $previous,
        );
    }
}
