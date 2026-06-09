<?php

declare(strict_types=1);

namespace App\Application\Promotion;

interface ReplicaPromoter
{
    public function promote(string $host, int $port): void;
}
