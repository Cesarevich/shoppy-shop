<?php

declare(strict_types=1);

namespace App\Catalog\Type\Infrastructure\Http;

use App\Catalog\Type\Domain\Exception\TypeAlreadyExists;
use App\Catalog\Type\Domain\Exception\TypeCodeAlreadyExists;
use App\Catalog\Type\Domain\Exception\TypeNotExists;
use App\Shared\Domain\DomainError;
use App\Shared\Infrastructure\Http\HttpErrorStatuses;
use Symfony\Component\HttpFoundation\Response;

final class TypeHttpErrorStatuses implements HttpErrorStatuses
{
    public function statusOf(DomainError $error): ?int
    {
        return match ($error::class) {
            TypeNotExists::class => Response::HTTP_BAD_REQUEST,
            TypeAlreadyExists::class,
            TypeCodeAlreadyExists::class => Response::HTTP_CONFLICT,
            default => null,
        };
    }
}
