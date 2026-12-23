<?php

declare(strict_types=1);

namespace App\Catalog\Product\Domain;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\ValueObject\ProductId;

final class ProductCategory
{
    public function __construct(
        private readonly Product $product,
        private readonly CategoryId $categoryId,
        private int $priority,
    ) {}

    public function productId(): ProductId
    {
        return $this->product->id();
    }

    public function categoryId(): CategoryId
    {
        return $this->categoryId;
    }

    public function priority(): int
    {
        return $this->priority;
    }

    public function changePriority(int $priority): void
    {
        $this->priority = $priority;
    }
}
