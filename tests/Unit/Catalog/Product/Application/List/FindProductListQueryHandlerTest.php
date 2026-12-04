<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Product\Application\List;

use App\Catalog\Product\Application\List\FindProductListQuery;
use App\Catalog\Product\Application\List\FindProductListQueryHandler;
use App\Catalog\Product\Application\List\ProductListFinder;
use App\Catalog\Product\Infrastructure\Persistence\InMemoryProductRepository;
use App\Tests\Mother\Catalog\Product\ProductMother;
use PHPUnit\Framework\TestCase;

final class FindProductListQueryHandlerTest extends TestCase
{
    public function testReturnsEmptyListWhenThereAreNoProducts(): void
    {
        $repository = new InMemoryProductRepository();

        $response = $this->handler($repository)->__invoke(new FindProductListQuery());

        self::assertSame([], $response->toArray());
    }

    public function testReturnsAllProducts(): void
    {
        $first = ProductMother::create();
        $second = ProductMother::create();

        $repository = new InMemoryProductRepository();
        $repository->save($first);
        $repository->save($second);

        $response = $this->handler($repository)->__invoke(new FindProductListQuery());

        self::assertSame(
            [$first->id()->value(), $second->id()->value()],
            array_column($response->toArray(), 'id'),
        );
    }

    private function handler(InMemoryProductRepository $repository): FindProductListQueryHandler
    {
        return new FindProductListQueryHandler(new ProductListFinder($repository));
    }
}
