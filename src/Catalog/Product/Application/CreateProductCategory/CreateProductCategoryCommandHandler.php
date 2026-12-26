<?php

declare(strict_types=1);

namespace App\Catalog\Product\Application\CreateProductCategory;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Shared\Domain\Bus\Command\CommandHandler;
use App\Shared\Domain\Bus\Event\EventBus;

// todo написать тест для данного класса
final readonly class CreateProductCategoryCommandHandler implements CommandHandler
{
    public function __construct(
        private ProductCategoryCreator $creator,
        private EventBus $bus,
    ) {}

    public function __invoke(CreateProductCategoryCommand $command): void
    {
        $product = $this->creator->__invoke(
            new ProductId($command->productId()),
            new CategoryId($command->categoryId()),
        );

        $this->bus->publish(...$product->pullDomainEvents());
    }
}
