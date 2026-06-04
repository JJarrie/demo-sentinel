<?php

declare(strict_types=1);

namespace App\Application\SentinelDemo\GetKeyValue;

final readonly class GetKeyValueHandler
{
    public function __construct(private KeyValueProvider $provider)
    {
    }

    public function __invoke(GetKeyValueQuery $query): GetKeyValueResponse
    {
        return $this->provider->get($query->key);
    }
}
