<?php

declare(strict_types=1);

namespace App\Application\SentinelDemo\GetKeyValue;

interface KeyValueProvider
{
    public function get(string $key): GetKeyValueResponse;
}
