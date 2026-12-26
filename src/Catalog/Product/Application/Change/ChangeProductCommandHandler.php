<?php

declare(strict_types=1);

namespace App\Catalog\Product\Application\Change;

use App\Catalog\Product\Domain\ValueObject\Dimensions;
use App\Catalog\Product\Domain\ValueObject\Ean;
use App\Catalog\Product\Domain\ValueObject\Money;
use App\Catalog\Product\Domain\ValueObject\ProductDescription;
use App\Catalog\Product\Domain\ValueObject\ProductDetails;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Product\Domain\ValueObject\ProductTitle;
use App\Catalog\Product\Domain\ValueObject\Year;
use App\Shared\Domain\Bus\Command\CommandHandler;
use App\Shared\Domain\Bus\Event\EventBus;

final readonly class ChangeProductCommandHandler implements CommandHandler
{
    public function __construct(
        private ProductChanger $changer,
        private EventBus $bus,
    ) {}

    public function __invoke(ChangeProductCommand $command): void
    {
        $description = $command->description();
        $ean = $command->ean();
        $year = $command->year();

        $product = $this->changer->__invoke(
            new ProductId($command->id()),
            new ProductDetails(
                new ProductTitle($command->title()),
                $ean !== null ? new Ean($ean) : null,
                $description !== null ? new ProductDescription($description) : null,
                $year !== null ? new Year($year) : null,
                Dimensions::fromPrimitives(
                    $command->weight(),
                    $command->length(),
                    $command->width(),
                    $command->height(),
                ),
                new Money($command->listPriceAmount(), $command->listPriceCurrency()),
            ),
        );

        $this->bus->publish(...$product->pullDomainEvents());
    }
}
