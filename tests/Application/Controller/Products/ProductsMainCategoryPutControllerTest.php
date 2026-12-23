<?php

declare(strict_types=1);

namespace App\Tests\Application\Controller\Products;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\ValueObject\ProductId;

final class ProductsMainCategoryPutControllerTest extends ProductsWebTestCase
{
    public function testProductChangeMainCategory(): void
    {
        $product = $this->storeProduct();
        $category = $this->storeCategory($product->typeId());
        $newCategory = $this->storeCategory($product->typeId());

        $this->client->jsonRequest(
            'PUT',
            '/products/' . $product->id()->value() . '/categories/' . $category->id()->value(),
        );
        self::assertResponseStatusCodeSame(201);
        $this->assertStoredProductCategory($product->id(), $category->id(), 1);

        $this->client->jsonRequest(
            'PUT',
            '/products/' . $product->id()->value() . '/categories/' . $newCategory->id()->value(),
        );
        self::assertResponseStatusCodeSame(201);
        $this->assertStoredProductCategory($product->id(), $category->id(), 1);
        $this->assertStoredProductCategory($product->id(), $newCategory->id(), 2);

        $this->client->jsonRequest(
            'PUT',
            '/products/' . $product->id()->value() . '/main-category/' . $newCategory->id()->value(),
        );

        self::assertResponseStatusCodeSame(204);
        $this->assertStoredProductCategory($product->id(), $category->id(), 2);
        $this->assertStoredProductCategory($product->id(), $newCategory->id(), 1);
    }

    public function testRejectsWhenProductDoesNotExist(): void
    {
        $this->client->jsonRequest(
            'PUT',
            '/products/' . ProductId::random()->value() . '/main-category/' . CategoryId::random()->value(),
        );

        self::assertResponseStatusCodeSame(400);
        self::assertSame('product_not_exists', $this->responseData()['error']);
    }

    public function testRejectsWhenProductCategoryDoesNotExist(): void
    {
        $product = $this->storeProduct();
        $category = $this->storeCategory($product->typeId());

        $this->client->jsonRequest(
            'PUT',
            '/products/' . $product->id()->value() . '/categories/' . $category->id()->value(),
        );
        self::assertResponseStatusCodeSame(201);

        $this->client->jsonRequest(
            'PUT',
            '/products/' . $product->id()->value() . '/main-category/' . CategoryId::random()->value(),
        );

        self::assertResponseStatusCodeSame(400);
        self::assertSame('product_category_not_exists', $this->responseData()['error']);
    }
}
