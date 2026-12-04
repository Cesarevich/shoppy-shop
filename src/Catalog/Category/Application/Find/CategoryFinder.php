<?php

declare(strict_types=1);

namespace App\Catalog\Category\Application\Find;

use App\Catalog\Category\Domain\Exception\CategoryNotExists;
use App\Catalog\Category\Domain\Category;
use App\Catalog\Category\Domain\Repository\CategoryRepository;
use App\Catalog\Category\Domain\ValueObject\CategoryId;

final readonly class CategoryFinder
{
    public function __construct(private CategoryRepository $repository) {}

    public function __invoke(CategoryId $id): Category
    {
        $category = $this->repository->search($id);
        if (null === $category) {
            throw new CategoryNotExists($id);
        }

        return $category;
    }
}
