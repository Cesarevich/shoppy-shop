<?php

declare(strict_types=1);

namespace App\Catalog\Category\Application\Find;

use App\Catalog\Category\Domain\Category;
use App\Shared\Domain\Bus\Query\Response;

final readonly class CategoryResponse implements Response
{
    public function __construct(
        public string $id,
        public string $typeId,
        public string $title,
        public ?string $parentId,
    ) {}

    public static function fromCategory(Category $category): self
    {
        return new self(
            $category->id()->value(),
            $category->typeId()->value(),
            $category->title()->value(),
            $category->parentId()?->value(),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'typeId' => $this->typeId,
            'title' => $this->title,
            'parentId' => $this->parentId,
        ];
    }
}
