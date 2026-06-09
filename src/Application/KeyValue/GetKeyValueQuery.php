<?php

declare(strict_types=1);

namespace App\Application\KeyValue;

final readonly class GetKeyValueQuery
{
    public function __construct(public string $key)
    {
    }
}
