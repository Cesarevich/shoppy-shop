<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Category\Application\Find;

use App\Catalog\Category\Application\Find\CategoryFinder;
use App\Catalog\Category\Application\Find\FindCategoryQuery;
use App\Catalog\Category\Application\Find\FindCategoryQueryHandler;
use App\Catalog\Category\Domain\Exception\CategoryNotExists;
use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Category\Infrastructure\Persistence\InMemoryCategoryRepository;
use App\Tests\Mother\Catalog\Category\CategoryMother;
use PHPUnit\Framework\TestCase;

final class FindCategoryQueryHandlerTest extends TestCase
{
    public function testReturnsChildCategory(): void
    {
        $parent = CategoryMother::create();
        $category = CategoryMother::create(parentId: $parent->id());
        $repository = new InMemoryCategoryRepository();
        $repository->save($parent);
        $repository->save($category);

        $response = $this->handler($repository)->__invoke(
            new FindCategoryQuery($category->id()->value()),
        );

        self::assertSame(
            [
                'id' => $category->id()->value(),
                'typeId' => $category->typeId()->value(),
                'title' => $category->title()->value(),
                'parentId' => $parent->id()->value(),
            ],
            $response->toArray(),
        );
    }

    public function testReturnsRootCategory(): void
    {
        $category = CategoryMother::create();
        $repository = new InMemoryCategoryRepository();
        $repository->save($category);

        $response = $this->handler($repository)->__invoke(
            new FindCategoryQuery($category->id()->value()),
        );

        self::assertSame(
            [
                'id' => $category->id()->value(),
                'typeId' => $category->typeId()->value(),
                'title' => $category->title()->value(),
                'parentId' => null,
            ],
            $response->toArray(),
        );
    }

    public function testFailsWhenCategoryDoesNotExist(): void
    {
        $this->expectException(CategoryNotExists::class);

        $this->handler(new InMemoryCategoryRepository())->__invoke(
            new FindCategoryQuery(CategoryId::random()->value()),
        );
    }

    private function handler(InMemoryCategoryRepository $repository): FindCategoryQueryHandler
    {
        return new FindCategoryQueryHandler(new CategoryFinder($repository));
    }
}
