<?php

declare(strict_types=1);

namespace App\Catalog\Product\Application\CreateProductCategory;

use App\Catalog\Category\Domain\Exception\CategoryNotExists;
use App\Catalog\Category\Domain\Repository\CategoryRepository;
use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\Exception\ProductCategoryTypeMismatch;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Domain\Repository\ProductRepository;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Shared\Domain\Bus\Event\EventBus;

final readonly class ProductCategoryCreator
{
    public function __construct(
        private ProductRepository $productRepository,
        private CategoryRepository $categoryRepository,
        private EventBus $bus,
    ) {}

    public function __invoke(
        ProductId $productId,
        CategoryId $categoryId,
    ): void {
        $product = $this->productRepository->search($productId);
        if (null === $product) {
            throw new ProductNotExists($productId);
        }

        $category = $this->categoryRepository->search($categoryId);
        if (null === $category) {
            throw new CategoryNotExists($categoryId);
        }

        if (!$product->typeId()->equals($category->typeId())) {
            throw new ProductCategoryTypeMismatch(
                $productId,
                $categoryId,
                $product->typeId(),
            );
        }

        $product->placeOn($categoryId);
        $this->productRepository->save($product);
        $this->bus->publish(...$product->pullDomainEvents());
    }
}
