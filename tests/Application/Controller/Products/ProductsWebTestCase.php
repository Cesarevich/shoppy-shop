<?php

declare(strict_types=1);

namespace App\Tests\Application\Controller\Products;

use App\Catalog\Category\Domain\Category;
use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Application\Create\CreateProductCommand;
use App\Catalog\Product\Domain\ListingStatus;
use App\Catalog\Product\Domain\Product;
use App\Catalog\Product\Domain\Repository\ProductRepository;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Type\Domain\Type;
use App\Catalog\Type\Domain\ValueObject\TypeId;
use App\Tests\Mother\Catalog\Category\CategoryMother;
use App\Tests\Mother\Catalog\Product\ProductMother;
use App\Tests\Mother\Catalog\Type\TypeMother;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ProductsWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = self::createClient();
    }

    protected function storeType(): Type
    {
        $type = TypeMother::create();

        $this->persist($type);

        return $type;
    }

    protected function storeProduct(ListingStatus $listingStatus = ListingStatus::Draft): Product
    {
        $product = ProductMother::create(
            typeId: $this->storeType()->id(),
            listingStatus: $listingStatus,
        );

        $this->persist($product);

        return $product;
    }

    protected function storeCategory(TypeId $typeId): Category
    {
        $category = CategoryMother::create(
            typeId: $typeId,
        );

        $this->persist($category);

        return $category;
    }

    /** @return array{Product, Category, Category} */
    protected function storeProductOnTwoCategories(): array
    {
        $product = $this->storeProduct();
        $category = $this->storeCategory($product->typeId());
        $newCategory = $this->storeCategory($product->typeId());

        $product->placeOn($category->id());
        $product->placeOn($newCategory->id());

        foreach ($product->categories() as $productCategory) {
            $this->persist($productCategory);
        }

        return [$product, $category, $newCategory];
    }

    protected function assertStoredProductCategory(
        ProductId $productId,
        CategoryId $categoryId,
        int $priority,
    ): void {
        $this->entityManager()->clear();

        /** @var ProductRepository $products */
        $products = self::getContainer()->get(ProductRepository::class);
        $product = $products->search($productId);
        if (null === $product) {
            throw new LogicException(sprintf('Product <%s> was not found after request.', $productId->value()));
        }

        foreach ($product->categories() as $productCategory) {
            if (!$productCategory->categoryId()->equals($categoryId)) {
                continue;
            }

            self::assertSame($priority, $productCategory->priority());

            return;
        }

        throw new LogicException(sprintf(
            'Product <%s> has no category <%s> after request.',
            $productId->value(),
            $categoryId->value(),
        ));
    }

    protected function assertStoredProductHasListingStatus(ListingStatus $expected, ProductId $id): void
    {
        $this->entityManager()->clear();

        /** @var ProductRepository $products */
        $products = self::getContainer()->get(ProductRepository::class);
        $product = $products->search($id);
        if (null === $product) {
            throw new LogicException(sprintf('Product <%s> was not found after request.', $id->value()));
        }

        self::assertSame(
            $expected,
            $product->listingStatus(),
            sprintf('Product <%s> stored with unexpected listing status.', $id->value()),
        );
    }

    /** @return array<string, mixed> */
    protected static function productPayload(CreateProductCommand $command): array
    {
        return [
            'typeId' => $command->typeId(),
            'title' => $command->title(),
            'ean' => $command->ean(),
            'description' => $command->description(),
            'year' => $command->year(),
            'weight' => $command->weight(),
            'length' => $command->length(),
            'width' => $command->width(),
            'height' => $command->height(),
            'listPriceAmount' => $command->listPriceAmount(),
            'listPriceCurrency' => $command->listPriceCurrency(),
        ];
    }

    /** @return array<array-key, mixed> */
    protected function responseData(): array
    {
        /** @var array<array-key, mixed> $data */
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        return $data;
    }

    private function persist(object $aggregate): void
    {
        $entityManager = $this->entityManager();
        $entityManager->persist($aggregate);
        $entityManager->flush();
    }

    private function entityManager(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get('doctrine')->getManager();

        return $entityManager;
    }
}
