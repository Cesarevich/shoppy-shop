<?php

declare(strict_types=1);

namespace App\Catalog\Product\Application\Change;

use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Domain\Repository\ProductRepository;
use App\Catalog\Product\Domain\ValueObject\ProductDetails;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Shared\Domain\Bus\Event\EventBus;

final readonly class ProductChange
{
    public function __construct(
        private ProductRepository $repository,
        private EventBus $bus,
    ) {}

    public function __invoke(
        ProductId $id,
        ProductDetails $productDetails,
    ): void {
        $product = $this->repository->search($id);
        if (null === $product) {
            throw new ProductNotExists($id);
        }
        $product->change($productDetails);

        $this->repository->save($product);
        $this->bus->publish(...$product->pullDomainEvents());
    }
}
