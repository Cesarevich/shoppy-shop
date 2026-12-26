<?php

declare(strict_types=1);

namespace App\Catalog\Product\Application\ChangeMainCategory;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Domain\Product;
use App\Catalog\Product\Domain\Repository\ProductRepository;
use App\Catalog\Product\Domain\ValueObject\ProductId;

final readonly class ProductMainCategoryChanger
{
    public function __construct(
        private ProductRepository $repository,
    ) {}

    public function __invoke(
        ProductId $productId,
        CategoryId $categoryId,
    ): Product {
        $product = $this->repository->search($productId);
        if (null === $product) {
            throw new ProductNotExists($productId);
        }

        $product->changeMainCategory($categoryId);
        $this->repository->save($product);

        return $product;
    }
}
