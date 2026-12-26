<?php

namespace App\Tests\Unit\Catalog\Product\Application\ChangeMainCategory;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Application\ChangeMainCategory\ChangeProductMainCategoryCommandHandler;
use App\Catalog\Product\Application\ChangeMainCategory\ProductMainCategoryChanger;
use App\Catalog\Product\Domain\Event\ProductMainCategoryChangedDomainEvent;
use App\Catalog\Product\Domain\Exception\ProductCategoryNotExists;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Product\Infrastructure\Persistence\InMemoryProductRepository;
use App\Shared\Domain\Bus\Event\EventBus;
use App\Tests\Mother\Catalog\Product\ChangeProductMainCategoryCommandMother;
use App\Tests\Mother\Catalog\Product\ProductMother;
use PHPUnit\Framework\TestCase;

class ChangeProductMainCategoryCommandHandlerTest extends TestCase
{
    private InMemoryProductRepository $productRepository;

    protected function setUp(): void
    {
        $this->productRepository = new InMemoryProductRepository();
    }
    public function testChangesMainCategory(): void
    {
        $command = ChangeProductMainCategoryCommandMother::create();
        $product = ProductMother::create(new ProductId($command->productId()));
        $categoryId = CategoryId::random();
        $secondCategoryId = new CategoryId($command->categoryId());
        $product->placeOn($categoryId);
        $product->placeOn($secondCategoryId);
        $product->pullDomainEvents();
        $this->productRepository->save($product);

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->once())
            ->method('publish')
            ->with($this->callback(
                static fn(ProductMainCategoryChangedDomainEvent $event): bool => $event->aggregateId() === $product->id()->value()
                    && 'product.category.main_changed' === $event::eventName(),
            ));

        $this->handler($this->productRepository, $eventBus)->__invoke($command);

        $savedProduct = $this->productRepository->search(new ProductId($command->productId()));
        self::assertNotNull($savedProduct);
        $priorityByCategoryId = [];
        foreach ($savedProduct->categories() as $category) {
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
        $command = ChangeProductMainCategoryCommandMother::create();

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $this->expectException(ProductNotExists::class);
        $this->handler($this->productRepository, $eventBus)->__invoke($command);
    }

    public function testFailsWhenProductCategoryDoesNotExist(): void
    {
        $command = ChangeProductMainCategoryCommandMother::create();
        $product = ProductMother::create(new ProductId($command->productId()));
        $this->productRepository->save($product);

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $this->expectException(ProductCategoryNotExists::class);
        $this->handler($this->productRepository, $eventBus)->__invoke($command);
    }

    private function handler(
        InMemoryProductRepository $repository,
        EventBus $eventBus,
    ): ChangeProductMainCategoryCommandHandler {
        return new ChangeProductMainCategoryCommandHandler(
            new ProductMainCategoryChanger($repository),
            $eventBus,
        );
    }
}
