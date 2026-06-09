<?php

declare(strict_types=1);

namespace App\Application\Promotion;

final readonly class PromoteReplicaHandler
{
    public function __construct(private ReplicaPromoter $promoter)
    {
    }

    public function __invoke(PromoteReplicaCommand $command): void
    {
        $this->promoter->promote($command->host, $command->port);
    }
}
