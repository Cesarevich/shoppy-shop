<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Product\Application\CreateProductCategory;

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
use App\Shared\Domain\Bus\Event\EventBus;
use App\Tests\Mother\Catalog\Category\CategoryMother;
use App\Tests\Mother\Catalog\Product\ProductMother;
use PHPUnit\Framework\TestCase;

final class ProductCategoryCreatorTest extends TestCase
{
    public function testCreatesProductCategory(): void
    {
        $productId = ProductId::random();
        $categoryId = CategoryId::random();
        $typeId = TypeId::random();
        $product = ProductMother::create(id: $productId, typeId: $typeId);
        $product->pullDomainEvents();
        $category = CategoryMother::create(id: $categoryId, typeId: $typeId);

        $productRepository = new InMemoryProductRepository();
        $productRepository->save($product);

        $categoryRepository = new InMemoryCategoryRepository();
        $categoryRepository->save($category);

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->once())
            ->method('publish')
            ->with($this->callback(
                static fn(ProductCategoryCreatedDomainEvent $event): bool => $event->aggregateId() === $productId->value()
                    && 'product.category.created' === $event::eventName()
                    && $categoryId->value() === $event->toPrimitives()['categoryId']
                    && 1 === $event->toPrimitives()['priority'],
            ));

        $creator = new ProductCategoryCreator(
            $productRepository,
            $categoryRepository,
            $eventBus,
        );

        $creator->__invoke($productId, $categoryId);
        $saved = $this->savedProduct($productRepository, $productId);
        self::assertCount(1, $saved->categories());
        self::assertTrue($saved->categories()[0]->categoryId()->equals($categoryId));
        self::assertSame(1, $saved->categories()[0]->priority());
    }

    public function testAddsAnotherCategoryOfTheSameType(): void
    {
        $productId = ProductId::random();
        $mainCategoryId = CategoryId::random();
        $extraCategoryId = CategoryId::random();
        $typeId = TypeId::random();
        $product = ProductMother::create(id: $productId, typeId: $typeId);
        $product->pullDomainEvents();
        $product->placeOn($mainCategoryId);
        $product->pullDomainEvents();
        $mainCategory = CategoryMother::create(id: $mainCategoryId, typeId: $typeId);
        $extraCategory = CategoryMother::create(id: $extraCategoryId, typeId: $typeId);

        $productRepository = new InMemoryProductRepository();
        $productRepository->save($product);

        $categoryRepository = new InMemoryCategoryRepository();
        $categoryRepository->save($mainCategory);
        $categoryRepository->save($extraCategory);

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->once())
            ->method('publish')
            ->with($this->callback(
                static fn(ProductCategoryCreatedDomainEvent $event): bool => $event->aggregateId() === $productId->value()
                    && 'product.category.created' === $event::eventName()
                    && $extraCategoryId->value() === $event->toPrimitives()['categoryId']
                    && 2 === $event->toPrimitives()['priority'],
            ));

        $creator = new ProductCategoryCreator(
            $productRepository,
            $categoryRepository,
            $eventBus,
        );

        $creator->__invoke($productId, $extraCategoryId);
        $saved = $this->savedProduct($productRepository, $productId);
        self::assertCount(2, $saved->categories());
        self::assertTrue($saved->categories()[0]->categoryId()->equals($mainCategoryId));
        self::assertSame(1, $saved->categories()[0]->priority());
        self::assertTrue($saved->categories()[1]->categoryId()->equals($extraCategoryId));
        self::assertSame(2, $saved->categories()[1]->priority());
    }

    public function testFailsWhenProductDoesNotExist(): void
    {
        $productId = ProductId::random();
        $categoryId = CategoryId::random();

        $productRepository = new InMemoryProductRepository();
        $categoryRepository = new InMemoryCategoryRepository();

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $creator = new ProductCategoryCreator(
            $productRepository,
            $categoryRepository,
            $eventBus,
        );

        $this->expectException(ProductNotExists::class);
        $creator->__invoke($productId, $categoryId);
    }

    public function testFailsWhenCategoryDoesNotExist(): void
    {
        $productId = ProductId::random();
        $categoryId = CategoryId::random();
        $typeId = TypeId::random();
        $product = ProductMother::create(id: $productId, typeId: $typeId);

        $productRepository = new InMemoryProductRepository();
        $productRepository->save($product);
        $categoryRepository = new InMemoryCategoryRepository();

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $creator = new ProductCategoryCreator(
            $productRepository,
            $categoryRepository,
            $eventBus,
        );

        $this->expectException(CategoryNotExists::class);
        $creator->__invoke($product->id(), $categoryId);
    }

    public function testFailsWhenTypesDiffer(): void
    {
        $productId = ProductId::random();
        $categoryId = CategoryId::random();
        $firstTypeId = TypeId::random();
        $secondTypeId = TypeId::random();
        $product = ProductMother::create(id: $productId, typeId: $firstTypeId);
        $category = CategoryMother::create(id: $categoryId, typeId: $secondTypeId);

        $productRepository = new InMemoryProductRepository();
        $productRepository->save($product);

        $categoryRepository = new InMemoryCategoryRepository();
        $categoryRepository->save($category);

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $creator = new ProductCategoryCreator(
            $productRepository,
            $categoryRepository,
            $eventBus,
        );

        $this->expectException(ProductCategoryTypeMismatch::class);
        $creator->__invoke($product->id(), $category->id());
    }

    public function testFailsWhenProductCategoryAlreadyExists(): void
    {
        $productId = ProductId::random();
        $categoryId = CategoryId::random();
        $typeId = TypeId::random();
        $product = ProductMother::create(id: $productId, typeId: $typeId);
        $product->pullDomainEvents();
        $product->placeOn($categoryId);
        $product->pullDomainEvents();
        $category = CategoryMother::create(id: $categoryId, typeId: $typeId);

        $productRepository = new InMemoryProductRepository();
        $productRepository->save($product);

        $categoryRepository = new InMemoryCategoryRepository();
        $categoryRepository->save($category);

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $creator = new ProductCategoryCreator(
            $productRepository,
            $categoryRepository,
            $eventBus,
        );

        $this->expectException(ProductCategoryAlreadyExists::class);
        $creator->__invoke($product->id(), $category->id());
    }

    private function savedProduct(InMemoryProductRepository $productRepository, ProductId $productId): Product
    {
        $saved = $productRepository->search($productId);
        self::assertNotNull($saved);

        return $saved;
    }
}
