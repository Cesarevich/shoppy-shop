<?php

declare(strict_types=1);

namespace App\Catalog\Product\Application\ChangeMainCategory;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Shared\Domain\Bus\Command\CommandHandler;
use App\Shared\Domain\Bus\Event\EventBus;

final readonly class ChangeProductMainCategoryCommandHandler implements CommandHandler
{
    public function __construct(
        private ProductMainCategoryChanger $changer,
        private EventBus $bus,
    ) {}

    public function __invoke(ChangeProductMainCategoryCommand $command): void
    {
        $product = $this->changer->__invoke(
            new ProductId($command->productId()),
            new CategoryId($command->categoryId()),
        );

        $this->bus->publish(...$product->pullDomainEvents());
    }
}
