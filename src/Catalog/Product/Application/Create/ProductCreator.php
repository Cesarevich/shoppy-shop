<?php

declare(strict_types=1);

namespace App\Catalog\Product\Application\Create;

use App\Catalog\Product\Domain\Exception\ProductAlreadyExists;
use App\Catalog\Product\Domain\Product;
use App\Catalog\Product\Domain\Repository\ProductRepository;
use App\Catalog\Product\Domain\ValueObject\ProductDetails;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Type\Domain\Exception\TypeNotExists;
use App\Catalog\Type\Domain\Repository\TypeRepository;
use App\Catalog\Type\Domain\ValueObject\TypeId;

final readonly class ProductCreator
{
    public function __construct(
        private ProductRepository $repository,
        private TypeRepository $types,
    ) {}

    public function __invoke(
        ProductId $id,
        TypeId $typeId,
        ProductDetails $productDetails,
    ): Product {
        if (null === $this->types->search($typeId)) {
            throw new TypeNotExists($typeId);
        }

        $product = $this->repository->search($id);

        if (null !== $product) {
            throw new ProductAlreadyExists($id);
        }

        $product = Product::create(
            $id,
            $typeId,
            $productDetails,
        );

        $this->repository->save($product);

        return $product;
    }
}
