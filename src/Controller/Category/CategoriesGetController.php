<?php

declare(strict_types=1);

namespace App\Controller\Category;

use App\Catalog\Category\Application\Find\FindCategoryQuery;
use App\Shared\Domain\Bus\Query\QueryBus;
use App\Shared\Domain\ValueObject\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class CategoriesGetController
{
    public function __construct(private readonly QueryBus $queryBus) {}

    #[Route('/categories/{id}', name: 'categories_get', methods: ['GET'], requirements: ['id' => Uuid::PATTERN])]
    public function __invoke(string $id): Response
    {
        $response = $this->queryBus->ask(new FindCategoryQuery($id));

        return new JsonResponse($response->toArray());
    }
}
