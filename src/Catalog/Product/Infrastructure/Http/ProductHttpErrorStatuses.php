<?php

declare(strict_types=1);

namespace App\Catalog\Product\Infrastructure\Http;

use App\Catalog\Product\Domain\Exception\ProductAlreadyExists;
use App\Catalog\Product\Domain\Exception\ProductAlreadyOnSale;
use App\Catalog\Product\Domain\Exception\ProductAlreadyWithdrawn;
use App\Catalog\Product\Domain\Exception\ProductCategoryAlreadyExists;
use App\Catalog\Product\Domain\Exception\ProductCategoryNotExists;
use App\Catalog\Product\Domain\Exception\ProductCategoryTypeMismatch;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Domain\Exception\ProductNotInDraft;
use App\Catalog\Product\Domain\Exception\ProductNotOnSale;
use App\Catalog\Product\Domain\Exception\ProductNotWithdrawn;
use App\Shared\Domain\DomainError;
use App\Shared\Infrastructure\Http\HttpErrorStatuses;
use Symfony\Component\HttpFoundation\Response;

final class ProductHttpErrorStatuses implements HttpErrorStatuses
{
    public function statusOf(DomainError $error): ?int
    {
        return match ($error::class) {
            ProductNotExists::class => Response::HTTP_NOT_FOUND,
            ProductAlreadyExists::class,
            ProductAlreadyOnSale::class,
            ProductAlreadyWithdrawn::class,
            ProductCategoryAlreadyExists::class,
            ProductNotInDraft::class,
            ProductNotOnSale::class,
            ProductNotWithdrawn::class => Response::HTTP_CONFLICT,
            ProductCategoryNotExists::class,
            ProductCategoryTypeMismatch::class => Response::HTTP_BAD_REQUEST,
            default => null,
        };
    }
}
