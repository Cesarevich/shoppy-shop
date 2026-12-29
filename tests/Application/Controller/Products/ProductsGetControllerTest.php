<?php

declare(strict_types=1);

namespace App\Tests\Application\Controller\Products;

use App\Catalog\Product\Domain\ListingStatus;
use App\Catalog\Product\Domain\ValueObject\ProductId;

final class ProductsGetControllerTest extends ProductsWebTestCase
{
    public function testFetchesProduct(): void
    {
        $product = $this->storeProduct();
        $id = $product->id()->value();

        $this->client->jsonRequest('GET', '/products/' . $id);

        self::assertResponseStatusCodeSame(200);
        self::assertJsonStringEqualsJsonString(
            json_encode([
                'id' => $id,
                'typeId' => $product->typeId()->value(),
                'title' => $product->title()->value(),
                'ean' => $product->ean()?->value(),
                'description' => $product->description()?->value(),
                'year' => $product->year()?->value(),
                'weight' => $product->dimensions()?->weight(),
                'length' => $product->dimensions()?->length(),
                'width' => $product->dimensions()?->width(),
                'height' => $product->dimensions()?->height(),
                'listingStatus' => ListingStatus::Draft,
                'listPriceAmount' => $product->listPrice()->amount(),
                'listPriceCurrency' => $product->listPrice()->currency(),
            ], JSON_THROW_ON_ERROR),
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testRejectsWhenProductDoesNotExist(): void
    {
        $this->client->jsonRequest('GET', '/products/' . ProductId::random()->value());

        self::assertResponseStatusCodeSame(404);
        self::assertJsonStringEqualsJsonString(
            '{"error":"product_not_exists"}',
            (string) $this->client->getResponse()->getContent(),
        );
    }
}
