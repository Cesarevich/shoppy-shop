<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Product\Application\Find;

use App\Catalog\Product\Application\Find\FindProductQuery;
use App\Catalog\Product\Application\Find\FindProductQueryHandler;
use App\Catalog\Product\Application\Find\ProductFinder;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Product\Infrastructure\Persistence\InMemoryProductRepository;
use App\Tests\Mother\Catalog\Product\ProductMother;
use PHPUnit\Framework\TestCase;

final class FindProductQueryHandlerTest extends TestCase
{
    public function testReturnsProduct(): void
    {
        $product = ProductMother::create();
        $repository = new InMemoryProductRepository();
        $repository->save($product);

        $response = $this->handler($repository)->__invoke(
            new FindProductQuery($product->id()->value()),
        );

        self::assertSame(
            [
                'id' => $product->id()->value(),
                'typeId' => $product->typeId()->value(),
                'title' => $product->title()->value(),
                'ean' => $product->ean()?->value(),
                'description' => $product->description()?->value(),
                'year' => $product->year()?->value(),
                'weight' => $product->dimensions()?->weight(),
                'length' => $product->dimensions()?->length(),
                'width' => $product->dimensions()?->width(),
                'height' => $product->dimensions()?->height(),
                'listingStatus' => $product->listingStatus()->value,
                'listPriceAmount' => $product->listPrice()->amount(),
                'listPriceCurrency' => $product->listPrice()->currency(),
            ],
            $response->toArray(),
        );
    }

    public function testFailsWhenProductDoesNotExist(): void
    {
        $this->expectException(ProductNotExists::class);

        $this->handler(new InMemoryProductRepository())->__invoke(
            new FindProductQuery(ProductId::random()->value()),
        );
    }

    private function handler(InMemoryProductRepository $repository): FindProductQueryHandler
    {
        return new FindProductQueryHandler(new ProductFinder($repository));
    }
}
