<?php

declare(strict_types=1);

namespace App\Application\SentinelDemo\SetKeyValue;

final readonly class SetKeyValueCommand
{
    public function __construct(
        public string $key,
        public string $value,
    ) {
    }
}
