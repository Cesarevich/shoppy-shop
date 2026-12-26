<?php

declare(strict_types=1);

namespace App\Catalog\Product\Infrastructure\Persistence;

use App\Catalog\Product\Domain\Product;
use App\Catalog\Product\Domain\ProductCategory;
use App\Catalog\Product\Domain\Products;
use App\Catalog\Product\Domain\Repository\ProductRepository;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Shared\Infrastructure\Persistence\Doctrine\DoctrineRepository;

final class DoctrineProductRepository extends DoctrineRepository implements ProductRepository
{
    public function save(Product $product): void
    {
        $this->persistAll($product, ...$product->categories());
    }

    // todo отдельным коммитом: search -> find, searchAll -> findAll.
    // find возвращает значение или null. get на репозиторий не добавляем:
    // отсутствие агрегата решают Finder и application-сервисы.
    public function search(ProductId $id): ?Product
    {
        $product = $this->repository(Product::class)->find($id);
        if (null === $product) {
            return null;
        }

        $this->fillCategories([$product]);

        return $product;
    }

    public function searchAll(): Products
    {
        /** @var list<Product> $products */
        $products = $this->repository(Product::class)->findAll();
        $this->fillCategories($products);

        return new Products($products);
    }

    /** @param list<Product> $products */
    private function fillCategories(array $products): void
    {
        if ($products === []) {
            return;
        }

        /** @var list<ProductCategory> $links */
        $links = $this->repository(ProductCategory::class)->findBy(
            ['product' => $products],
            ['priority' => 'ASC'],
        );

        /** @var array<string, list<ProductCategory>> $byProductId */
        $byProductId = [];
        foreach ($links as $link) {
            $byProductId[$link->productId()->value()][] = $link;
        }

        foreach ($products as $product) {
            $product->restoreCategories($byProductId[$product->id()->value()] ?? []);
        }
    }
}
