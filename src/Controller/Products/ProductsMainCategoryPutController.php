<?php

declare(strict_types=1);

namespace App\Controller\Products;

use App\Catalog\Product\Application\ChangeMainCategory\ChangeProductMainCategoryCommand;
use App\Catalog\Product\Domain\Exception\ProductCategoryNotExists;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Shared\Domain\Bus\Command\CommandBus;
use App\Shared\Domain\ValueObject\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class ProductsMainCategoryPutController
{
    public function __construct(private readonly CommandBus $commandBus) {}

    #[Route(
        '/products/{productId}/main-category/{categoryId}',
        name: 'products_main_category_put',
        methods: ['PUT'],
        requirements: ['productId' => Uuid::PATTERN, 'categoryId' => Uuid::PATTERN],
    )]
    public function __invoke(string $productId, string $categoryId): Response
    {
        try {
            $this->commandBus->dispatch(
                new ChangeProductMainCategoryCommand(
                    $productId,
                    $categoryId,
                ),
            );
        } catch (ProductNotExists) {
            return new JsonResponse(['error' => 'product_not_exists'], Response::HTTP_BAD_REQUEST);
        } catch (ProductCategoryNotExists) {
            return new JsonResponse(['error' => 'product_category_not_exists'], Response::HTTP_BAD_REQUEST);
        }

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
