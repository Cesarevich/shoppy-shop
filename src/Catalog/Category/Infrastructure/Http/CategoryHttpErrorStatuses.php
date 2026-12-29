<?php

declare(strict_types=1);

namespace App\Catalog\Category\Infrastructure\Http;

use App\Catalog\Category\Domain\Exception\CategoryAlreadyExists;
use App\Catalog\Category\Domain\Exception\CategoryNotExists;
use App\Catalog\Category\Domain\Exception\CategoryParentTypeMismatch;
use App\Shared\Domain\DomainError;
use App\Shared\Infrastructure\Http\HttpErrorStatuses;
use Symfony\Component\HttpFoundation\Response;

final class CategoryHttpErrorStatuses implements HttpErrorStatuses
{
    public function statusOf(DomainError $error): ?int
    {
        return match ($error::class) {
            CategoryNotExists::class => Response::HTTP_NOT_FOUND,
            CategoryAlreadyExists::class => Response::HTTP_CONFLICT,
            CategoryParentTypeMismatch::class => Response::HTTP_BAD_REQUEST,
            default => null,
        };
    }
}
