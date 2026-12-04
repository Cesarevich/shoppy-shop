<?php

declare(strict_types=1);

namespace App\Catalog\Category\Application\Find;

use App\Catalog\Category\Domain\ValueObject\CategoryId;
use App\Shared\Domain\Bus\Query\QueryHandler;

final readonly class FindCategoryQueryHandler implements QueryHandler
{
    public function __construct(private CategoryFinder $finder) {}

    public function __invoke(FindCategoryQuery $query): CategoryResponse
    {
        $category = $this->finder->__invoke(new CategoryId($query->id()));

        return CategoryResponse::fromCategory($category);
    }
}
