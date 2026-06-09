<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Application\KeyValue\GetKeyValueResponse;
use App\Application\KeyValue\KeyValueProvider;
use App\Application\KeyValue\KeyValueWriter;
use App\Infrastructure\Direct\DirectKeyValueProvider;
use App\Infrastructure\Sentinel\SentinelKeyValueProvider;
use App\Infrastructure\Sentinel\SentinelUnreachableException;

/**
 * Tries Sentinel-based key/value access first; falls back to direct node
 * probing when no Sentinel is reachable yet.
 */
final class ResilientKeyValueProvider implements KeyValueProvider, KeyValueWriter
{
    public function __construct(
        private readonly SentinelKeyValueProvider $sentinel,
        private readonly DirectKeyValueProvider $direct,
    ) {
    }

    public function get(string $key): GetKeyValueResponse
    {
        try {
            return $this->sentinel->get($key);
        } catch (SentinelUnreachableException) {
            return $this->direct->get($key);
        }
    }

    public function set(string $key, string $value): void
    {
        try {
            $this->sentinel->set($key, $value);
        } catch (SentinelUnreachableException) {
            $this->direct->set($key, $value);
        }
    }
}
