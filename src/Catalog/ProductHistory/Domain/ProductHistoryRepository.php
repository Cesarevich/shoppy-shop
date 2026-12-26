<?php

declare(strict_types=1);

namespace App\Catalog\ProductHistory\Domain;

use App\Catalog\Product\Domain\ValueObject\ProductId;

interface ProductHistoryRepository
{
    public function save(ProductHistory $history): void;

    public function find(string $id): ?ProductHistory;

    public function findAll(ProductId $id): ProductHistories;
}
