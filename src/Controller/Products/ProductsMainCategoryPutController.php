<?php

declare(strict_types=1);

namespace App\Controller\Products;

use App\Catalog\Product\Application\ChangeMainCategory\ChangeProductMainCategoryCommand;
use App\Shared\Domain\Bus\Command\CommandBus;
use App\Shared\Domain\ValueObject\Uuid;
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
        $this->commandBus->dispatch(
            new ChangeProductMainCategoryCommand(
                $productId,
                $categoryId,
            ),
        );

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
