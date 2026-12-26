<?php

namespace App\Tests\Mother\Catalog\Product;

use App\Catalog\Product\Application\ChangeMainCategory\ChangeProductMainCategoryCommand;

class ChangeProductMainCategoryCommandMother
{
    public static function create(
        ?string $productId = null,
        ?string $categoryId = null,
    ): ChangeProductMainCategoryCommand {
        return new ChangeProductMainCategoryCommand(
            $productId ?? '1c8f8d2e-6b1a-4f3c-9e7d-2a4b6c8d0e1f',
            $categoryId ?? 'a1b2c3d4-e5f6-4a5b-8c9d-0e1f2a3b4c5d',
        );
    }
}
