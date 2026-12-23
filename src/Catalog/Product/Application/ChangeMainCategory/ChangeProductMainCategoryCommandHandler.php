<?php

declare(strict_types=1);

namespace App\Catalog\Product\Application\ChangeMainCategory;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Shared\Domain\Bus\Command\CommandHandler;

final readonly class ChangeProductMainCategoryCommandHandler implements CommandHandler
{
    public function __construct(private ProductMainCategoryChanger $changer) {}

    public function __invoke(ChangeProductMainCategoryCommand $command): void
    {
        $this->changer->__invoke(
            new ProductId($command->productId()),
            new CategoryId($command->categoryId()),
        );
    }
}
