<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Product\Application\ChangeMainCategory;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Application\ChangeMainCategory\ProductMainCategoryChanger;
use App\Catalog\Product\Domain\Exception\ProductCategoryNotExists;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Domain\Product;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Product\Infrastructure\Persistence\InMemoryProductRepository;
use App\Tests\Mother\Catalog\Product\ProductMother;
use PHPUnit\Framework\TestCase;

// todo удалить как дубликат, всё проверяется в handler
final class ProductMainCategoryChangerTest extends TestCase
{
    private InMemoryProductRepository $productRepository;

    private ProductMainCategoryChanger $changer;

    protected function setUp(): void
    {
        $this->productRepository = new InMemoryProductRepository();
        $this->changer = new ProductMainCategoryChanger(
            $this->productRepository,
        );
    }

    private function generatePersistedProduct(): Product
    {
        $productId = ProductId::random();
        $product = ProductMother::create(id: $productId);

        $this->productRepository->save($product);

        return $product;
    }
    public function testChangesMainCategory(): void
    {
        $product = $this->generatePersistedProduct();
        $categoryId = CategoryId::random();
        $secondCategoryId = CategoryId::random();
        $product->placeOn($categoryId);
        $product->placeOn($secondCategoryId);
        $product->pullDomainEvents();

        $this->productRepository->save($product);

        $this->changer->__invoke($product->id(), $secondCategoryId);
        $priorityByCategoryId = [];
        foreach ($product->categories() as $category) {
            $priorityByCategoryId[$category->categoryId()->value()] = $category->priority();
        }

        self::assertSame(
            [
                $categoryId->value() => 2,
                $secondCategoryId->value() => 1,
            ],
            $priorityByCategoryId,
        );
    }

    public function testFailsWhenProductDoesNotExist(): void
    {
        $productId = ProductId::random();
        $categoryId = CategoryId::random();

        $this->expectException(ProductNotExists::class);
        $this->changer->__invoke($productId, $categoryId);
    }

    public function testFailsWhenProductCategoryDoesNotExist(): void
    {
        $product = $this->generatePersistedProduct();
        $categoryId = CategoryId::random();
        $missingCategoryId = CategoryId::random();
        $product->placeOn($categoryId);
        $product->pullDomainEvents();

        $this->productRepository->save($product);

        $this->expectException(ProductCategoryNotExists::class);
        $this->changer->__invoke($product->id(), $missingCategoryId);
    }
}
