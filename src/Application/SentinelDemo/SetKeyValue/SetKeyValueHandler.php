<?php

declare(strict_types=1);

namespace App\Application\SentinelDemo\SetKeyValue;

final readonly class SetKeyValueHandler
{
    public function __construct(private KeyValueWriter $writer)
    {
    }

    public function __invoke(SetKeyValueCommand $command): void
    {
        $this->writer->set($command->key, $command->value);
    }
}
