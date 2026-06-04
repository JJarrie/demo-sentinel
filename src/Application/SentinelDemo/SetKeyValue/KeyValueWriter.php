<?php

declare(strict_types=1);

namespace App\Application\SentinelDemo\SetKeyValue;

interface KeyValueWriter
{
    public function set(string $key, string $value): void;
}
