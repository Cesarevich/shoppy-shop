<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Product\Application\CreateProductCategory;

use App\Catalog\Category\Domain\Category;
use App\Catalog\Category\Domain\Exception\CategoryNotExists;
use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Category\Infrastructure\Persistence\InMemoryCategoryRepository;
use App\Catalog\Product\Application\CreateProductCategory\ProductCategoryCreator;
use App\Catalog\Product\Domain\Event\ProductCategoryCreatedDomainEvent;
use App\Catalog\Product\Domain\Exception\ProductCategoryAlreadyExists;
use App\Catalog\Product\Domain\Exception\ProductCategoryTypeMismatch;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Domain\Product;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Product\Infrastructure\Persistence\InMemoryProductRepository;
use App\Catalog\Type\Domain\ValueObject\TypeId;
use App\Tests\Mother\Catalog\Category\CategoryMother;
use App\Tests\Mother\Catalog\Product\ProductMother;
use PHPUnit\Framework\TestCase;

final class ProductCategoryCreatorTest extends TestCase
{
    private InMemoryProductRepository $productRepository;

    private InMemoryCategoryRepository $categoryRepository;

    private ProductCategoryCreator $creator;

    protected function setUp(): void
    {
        $this->productRepository = new InMemoryProductRepository();
        $this->categoryRepository = new InMemoryCategoryRepository();
        $this->creator = new ProductCategoryCreator(
            $this->productRepository,
            $this->categoryRepository,
        );
    }

    public function testCreatesProductCategory(): void
    {
        $product = $this->generatePersistedProduct();
        $category = $this->generatePersistedCategory($product->typeId());

        $placed = $this->creator->__invoke($product->id(), $category->id());

        $saved = $this->productRepository->search($product->id());
        self::assertNotNull($saved);
        self::assertCount(1, $saved->categories());
        self::assertTrue($saved->categories()[0]->categoryId()->equals($category->id()));
        self::assertSame(1, $saved->categories()[0]->priority());

        $events = $placed->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertTrue(
            ProductCategoryCreatedDomainEvent::fromProductCategory($saved->categories()[0])->equals($events[0]),
        );
    }

    public function testAddsAnotherCategoryOfTheSameType(): void
    {
        $product = $this->generatePersistedProduct();
        $mainCategory = $this->generatePersistedCategory($product->typeId());
        $extraCategory = $this->generatePersistedCategory($product->typeId());
        $product->placeOn($mainCategory->id());
        $product->pullDomainEvents();
        $this->productRepository->save($product);

        $placed = $this->creator->__invoke($product->id(), $extraCategory->id());

        $saved = $this->productRepository->search($product->id());
        self::assertNotNull($saved);
        self::assertCount(2, $saved->categories());
        self::assertTrue($saved->categories()[0]->categoryId()->equals($mainCategory->id()));
        self::assertSame(1, $saved->categories()[0]->priority());
        self::assertTrue($saved->categories()[1]->categoryId()->equals($extraCategory->id()));
        self::assertSame(2, $saved->categories()[1]->priority());

        $events = $placed->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertTrue(
            ProductCategoryCreatedDomainEvent::fromProductCategory($saved->categories()[1])->equals($events[0]),
        );
    }

    public function testFailsWhenProductDoesNotExist(): void
    {
        $this->expectException(ProductNotExists::class);
        $this->creator->__invoke(ProductId::random(), CategoryId::random());
    }

    public function testFailsWhenCategoryDoesNotExist(): void
    {
        $product = $this->generatePersistedProduct();

        $this->expectException(CategoryNotExists::class);
        $this->creator->__invoke($product->id(), CategoryId::random());
    }

    public function testFailsWhenTypesDiffer(): void
    {
        $product = $this->generatePersistedProduct();
        $category = $this->generatePersistedCategory();

        $this->expectException(ProductCategoryTypeMismatch::class);
        $this->creator->__invoke($product->id(), $category->id());
    }

    public function testFailsWhenProductCategoryAlreadyExists(): void
    {
        $product = $this->generatePersistedProduct();
        $category = $this->generatePersistedCategory($product->typeId());
        $product->placeOn($category->id());
        $product->pullDomainEvents();
        $this->productRepository->save($product);

        $this->expectException(ProductCategoryAlreadyExists::class);
        $this->creator->__invoke($product->id(), $category->id());
    }

    private function generatePersistedProduct(?TypeId $typeId = null): Product
    {
        $product = ProductMother::create(id: ProductId::random(), typeId: $typeId ?? TypeId::random());
        $this->productRepository->save($product);

        return $product;
    }

    private function generatePersistedCategory(?TypeId $typeId = null): Category
    {
        $category = CategoryMother::create(id: CategoryId::random(), typeId: $typeId ?? TypeId::random());
        $this->categoryRepository->save($category);

        return $category;
    }
}
