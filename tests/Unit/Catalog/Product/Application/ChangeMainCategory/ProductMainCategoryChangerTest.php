<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Product\Application\ChangeMainCategory;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Application\ChangeMainCategory\ProductMainCategoryChanger;
use App\Catalog\Product\Domain\Event\ProductMainCategoryChangedDomainEvent;
use App\Catalog\Product\Domain\Exception\ProductCategoryNotExists;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Domain\Product;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Product\Infrastructure\Persistence\InMemoryProductRepository;
use App\Shared\Domain\Bus\Event\EventBus;
use App\Tests\Mother\Catalog\Product\ProductMother;
use PHPUnit\Framework\TestCase;

final class ProductMainCategoryChangerTest extends TestCase
{
    public function testChangesMainCategory(): void
    {
        $productId = ProductId::random();
        $categoryId = CategoryId::random();
        $secondCategoryId = CategoryId::random();
        $product = ProductMother::create(id: $productId);
        $product->placeOn($categoryId);
        $product->placeOn($secondCategoryId);
        $product->pullDomainEvents();

        $productRepository = new InMemoryProductRepository();
        $productRepository->save($product);

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->once())
            ->method('publish')
            ->with($this->callback(
                static fn(ProductMainCategoryChangedDomainEvent $event): bool => $event->aggregateId() === $productId->value()
                    && 'product.category.main_changed' === $event::eventName()
                    && $secondCategoryId->value() === $event->toPrimitives()['categoryId'],
            ));

        $changer = new ProductMainCategoryChanger(
            $productRepository,
            $eventBus,
        );

        $changer->__invoke($productId, $secondCategoryId);
        $saved = $this->savedProduct($productRepository, $productId);
        $priorityByCategoryId = [];
        foreach ($saved->categories() as $category) {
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
        $productRepository = new InMemoryProductRepository();

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $changer = new ProductMainCategoryChanger(
            $productRepository,
            $eventBus,
        );

        $this->expectException(ProductNotExists::class);
        $changer->__invoke($productId, $categoryId);
    }

    public function testFailsWhenProductCategoryDoesNotExist(): void
    {
        $productId = ProductId::random();
        $categoryId = CategoryId::random();
        $missingCategoryId = CategoryId::random();
        $product = ProductMother::create(id: $productId);
        $product->placeOn($categoryId);
        $product->pullDomainEvents();

        $productRepository = new InMemoryProductRepository();
        $productRepository->save($product);

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $changer = new ProductMainCategoryChanger(
            $productRepository,
            $eventBus,
        );

        $this->expectException(ProductCategoryNotExists::class);
        $changer->__invoke($productId, $missingCategoryId);
    }

    private function savedProduct(InMemoryProductRepository $productRepository, ProductId $productId): Product
    {
        $saved = $productRepository->search($productId);
        self::assertNotNull($saved);

        return $saved;
    }
}
