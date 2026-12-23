<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Product\Domain;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\Event\ProductMainCategoryChangedDomainEvent;
use App\Catalog\Product\Domain\Exception\ProductCategoryNotExists;
use App\Tests\Mother\Catalog\Product\ProductMother;
use PHPUnit\Framework\TestCase;

final class ProductMainCategoryTest extends TestCase
{
    public function testChangesMainCategory(): void
    {
        $product = ProductMother::create();
        $categoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e17');
        $secondCategoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e18');
        $product->placeOn($categoryId);
        $product->placeOn($secondCategoryId);
        $product->pullDomainEvents();

        $product->changeMainCategory($secondCategoryId);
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

        $events = $product->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(ProductMainCategoryChangedDomainEvent::class, $events[0]);
        self::assertSame('product.category.main_changed', $events[0]::eventName());
        self::assertSame($product->id()->value(), $events[0]->aggregateId());
        self::assertSame($secondCategoryId->value(), $events[0]->toPrimitives()['categoryId']);
    }

    public function testDoesNothingWhenCategoryIsAlreadyMain(): void
    {
        $product = ProductMother::create();
        $categoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e17');
        $secondCategoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e18');
        $product->placeOn($categoryId);
        $product->placeOn($secondCategoryId);
        $product->pullDomainEvents();

        $product->changeMainCategory($categoryId);
        $priorityByCategoryId = [];
        foreach ($product->categories() as $category) {
            $priorityByCategoryId[$category->categoryId()->value()] = $category->priority();
        }

        self::assertSame(
            [
                $categoryId->value() => 1,
                $secondCategoryId->value() => 2,
            ],
            $priorityByCategoryId,
        );
        self::assertCount(0, $product->pullDomainEvents());
    }

    public function testKeepsOtherCategoryPriorities(): void
    {
        $product = ProductMother::create();
        $categoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e17');
        $secondCategoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e18');
        $thirdCategoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e19');
        $product->placeOn($categoryId);
        $product->placeOn($secondCategoryId);
        $product->placeOn($thirdCategoryId);

        $product->changeMainCategory($thirdCategoryId);
        $priorityByCategoryId = [];
        foreach ($product->categories() as $category) {
            $priorityByCategoryId[$category->categoryId()->value()] = $category->priority();
        }

        self::assertSame(
            [
                $categoryId->value() => 3,
                $secondCategoryId->value() => 2,
                $thirdCategoryId->value() => 1,
            ],
            $priorityByCategoryId,
        );
    }

    public function testFailsWhenProductCategoryDoesNotExist(): void
    {
        $product = ProductMother::create();
        $categoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e17');
        $missingCategoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e18');
        $product->placeOn($categoryId);
        $product->pullDomainEvents();

        $this->expectException(ProductCategoryNotExists::class);
        $product->changeMainCategory($missingCategoryId);
    }

    public function testFailsWhenProductHasNoCategories(): void
    {
        $product = ProductMother::create();
        $categoryId = new CategoryId('3c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e17');

        $this->expectException(ProductCategoryNotExists::class);
        $product->changeMainCategory($categoryId);
    }
}
