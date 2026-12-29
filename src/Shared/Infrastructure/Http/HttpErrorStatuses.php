<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use App\Shared\Domain\DomainError;

interface HttpErrorStatuses
{
    public function statusOf(DomainError $error): ?int;
}
