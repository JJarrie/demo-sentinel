<?php

declare(strict_types=1);

namespace App\Application\KeyValue;

interface KeyValueProvider
{
    public function get(string $key): GetKeyValueResponse;
}
