<?php

declare(strict_types=1);

namespace App\Catalog\Product\Domain;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\Event\ProductCategoryCreatedDomainEvent;
use App\Catalog\Product\Domain\Event\ProductChangedDomainEvent;
use App\Catalog\Product\Domain\Event\ProductCreatedDomainEvent;
use App\Catalog\Product\Domain\Event\ProductListedDomainEvent;
use App\Catalog\Product\Domain\Event\ProductMainCategoryChangedDomainEvent;
use App\Catalog\Product\Domain\Event\ProductRelistedDomainEvent;
use App\Catalog\Product\Domain\Event\ProductWithdrawnDomainEvent;
use App\Catalog\Product\Domain\Exception\ProductAlreadyOnSale;
use App\Catalog\Product\Domain\Exception\ProductAlreadyWithdrawn;
use App\Catalog\Product\Domain\Exception\ProductCategoryAlreadyExists;
use App\Catalog\Product\Domain\Exception\ProductCategoryNotExists;
use App\Catalog\Product\Domain\Exception\ProductNotInDraft;
use App\Catalog\Product\Domain\Exception\ProductNotOnSale;
use App\Catalog\Product\Domain\Exception\ProductNotWithdrawn;
use App\Catalog\Product\Domain\ValueObject\Dimensions;
use App\Catalog\Product\Domain\ValueObject\Ean;
use App\Catalog\Product\Domain\ValueObject\Money;
use App\Catalog\Product\Domain\ValueObject\ProductDescription;
use App\Catalog\Product\Domain\ValueObject\ProductDetails;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Product\Domain\ValueObject\ProductTitle;
use App\Catalog\Product\Domain\ValueObject\Year;
use App\Catalog\Type\Domain\ValueObject\TypeId;
use App\Shared\Domain\Aggregate\AggregateRoot;

final class Product extends AggregateRoot
{
    public function __construct(
        private readonly ProductId $id,
        private readonly TypeId $typeId,
        private ProductDetails $productDetails,
        private ListingStatus $listingStatus,
        /** @var list<ProductCategory> */
        private array $categories = [],
    ) {}

    public static function create(
        ProductId $id,
        TypeId $typeId,
        ProductDetails $productDetails,
    ): self {
        $product = new self($id, $typeId, $productDetails, ListingStatus::Draft);
        $product->record(ProductCreatedDomainEvent::fromProduct($product));

        return $product;
    }

    public function change(
        ProductDetails $productDetails,
    ): void {
        $event = ProductChangedDomainEvent::fromChange($this, $productDetails);

        $this->productDetails = $productDetails;

        if ($event !== null) {
            $this->record($event);
        }
    }

    public function listOnSale(): void
    {
        if ($this->listingStatus === ListingStatus::OnSale) {
            throw new ProductAlreadyOnSale($this->id);
        }

        if ($this->listingStatus !== ListingStatus::Draft) {
            throw new ProductNotInDraft($this->id);
        }

        $this->listingStatus = ListingStatus::OnSale;
        $this->record(ProductListedDomainEvent::fromProduct($this));
    }

    public function relistOnSale(): void
    {
        if ($this->listingStatus === ListingStatus::OnSale) {
            throw new ProductAlreadyOnSale($this->id);
        }

        if ($this->listingStatus !== ListingStatus::Withdrawn) {
            throw new ProductNotWithdrawn($this->id);
        }

        $this->listingStatus = ListingStatus::OnSale;
        $this->record(ProductRelistedDomainEvent::fromProduct($this));
    }

    public function placeOn(CategoryId $categoryId): void
    {
        $nextPriority = 1;

        foreach ($this->categories as $productCategory) {
            if ($productCategory->categoryId()->equals($categoryId)) {
                throw new ProductCategoryAlreadyExists($this->id, $categoryId);
            }

            $nextPriority = max($nextPriority, $productCategory->priority() + 1);
        }

        $productCategory = new ProductCategory(
            $this,
            $categoryId,
            $nextPriority,
        );
        $this->categories[] = $productCategory;
        $this->record(ProductCategoryCreatedDomainEvent::fromProductCategory($productCategory));
    }

    public function changeMainCategory(CategoryId $categoryId): void
    {
        $newMainCategory = null;
        $currentMainCategory = null;

        foreach ($this->categories as $productCategory) {
            if ($productCategory->categoryId()->equals($categoryId)) {
                $newMainCategory = $productCategory;
            }

            if ($productCategory->priority() === 1) {
                $currentMainCategory = $productCategory;
            }
        }

        if ($newMainCategory === null) {
            throw new ProductCategoryNotExists($this->id, $categoryId);
        }

        if ($newMainCategory === $currentMainCategory) {
            return;
        }

        $previousPriority = $newMainCategory->priority();
        $newMainCategory->changePriority(1);

        if ($currentMainCategory !== null) {
            $currentMainCategory->changePriority($previousPriority);
        }

        $this->record(ProductMainCategoryChangedDomainEvent::fromProductCategory($newMainCategory));
    }

    public function withdraw(): void
    {
        if ($this->listingStatus === ListingStatus::Withdrawn) {
            throw new ProductAlreadyWithdrawn($this->id);
        }

        if ($this->listingStatus !== ListingStatus::OnSale) {
            throw new ProductNotOnSale($this->id);
        }

        $this->listingStatus = ListingStatus::Withdrawn;
        $this->record(ProductWithdrawnDomainEvent::fromProduct($this));
    }

    public function id(): ProductId
    {
        return $this->id;
    }

    /** @param list<ProductCategory> $categories */
    public function restoreCategories(array $categories): void
    {
        $this->categories = $categories;
    }

    /** @return list<ProductCategory> */
    public function categories(): array
    {
        return $this->categories;
    }

    public function typeId(): TypeId
    {
        return $this->typeId;
    }

    public function title(): ProductTitle
    {
        return $this->productDetails->title;
    }

    public function ean(): ?Ean
    {
        return $this->productDetails->ean;
    }

    public function description(): ?ProductDescription
    {
        return $this->productDetails->description;
    }

    public function year(): ?Year
    {
        return $this->productDetails->year;
    }

    public function dimensions(): ?Dimensions
    {
        return $this->productDetails->dimensions;
    }

    public function listingStatus(): ListingStatus
    {
        return $this->listingStatus;
    }

    public function listPrice(): Money
    {
        return $this->productDetails->listPrice;
    }
}
