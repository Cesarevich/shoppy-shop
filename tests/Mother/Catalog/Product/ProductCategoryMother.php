<?php

declare(strict_types=1);

namespace App\Tests\Mother\Catalog\Product;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\Product;
use App\Catalog\Product\Domain\ProductCategory;

final class ProductCategoryMother
{
    public static function create(
        Product $product,
        ?CategoryId $categoryId = null,
        int $priority = 1,
    ): ProductCategory {
        return new ProductCategory(
            $product,
            $categoryId ?? CategoryId::random(),
            $priority,
        );
    }
}
