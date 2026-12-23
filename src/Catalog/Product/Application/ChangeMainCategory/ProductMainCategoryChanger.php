<?php

declare(strict_types=1);

namespace App\Catalog\Product\Application\ChangeMainCategory;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Application\Find\ProductFinder;
use App\Catalog\Product\Domain\Repository\ProductRepository;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Shared\Domain\Bus\Event\EventBus;

final readonly class ProductMainCategoryChanger
{
    public function __construct(
        private ProductRepository $repository,
        private EventBus $bus,
    ) {}

    public function __invoke(
        ProductId $productId,
        CategoryId $categoryId,
    ): void {
        $product = new ProductFinder($this->repository)->__invoke($productId);
        $product->changeMainCategory($categoryId);

        $this->repository->save($product);
        $this->bus->publish(...$product->pullDomainEvents());
    }
}
