<?php

declare(strict_types=1);

namespace App\Controller\Products;

use App\Catalog\Category\Domain\Exception\CategoryNotExists;
use App\Catalog\Product\Application\CreateProductCategory\CreateProductCategoryCommand;
use App\Catalog\Product\Domain\Exception\ProductCategoryAlreadyExists;
use App\Catalog\Product\Domain\Exception\ProductCategoryTypeMismatch;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Shared\Domain\Bus\Command\CommandBus;
use App\Shared\Domain\ValueObject\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class ProductsCategoryPutController
{
    public function __construct(private readonly CommandBus $commandBus) {}

    #[Route(
        '/products/{productId}/categories/{categoryId}',
        name: 'products_category_put',
        methods: ['PUT'],
        requirements: ['productId' => Uuid::PATTERN, 'categoryId' => Uuid::PATTERN],
    )]
    public function __invoke(string $productId, string $categoryId): Response
    {
        try {
            $this->commandBus->dispatch(
                new CreateProductCategoryCommand(
                    $productId,
                    $categoryId,
                ),
            );
        } catch (ProductNotExists|CategoryNotExists|ProductCategoryTypeMismatch $e) {
            return new JsonResponse(['error' => $e->errorCode()], Response::HTTP_BAD_REQUEST);
        } catch (ProductCategoryAlreadyExists $e) {
            return new JsonResponse(['error' => $e->errorCode()], Response::HTTP_CONFLICT);
        }

        return new Response('', Response::HTTP_CREATED);
    }
}
