<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Product\Application\Create;

use App\Catalog\Product\Application\Create\CreateProductCommandHandler;
use App\Catalog\Product\Application\Create\ProductCreator;
use App\Catalog\Product\Domain\Event\ProductCreatedDomainEvent;
use App\Catalog\Product\Domain\ValueObject\ProductId;
use App\Catalog\Product\Infrastructure\Persistence\InMemoryProductRepository;
use App\Catalog\Type\Domain\Exception\TypeNotExists;
use App\Catalog\Type\Domain\ValueObject\TypeId;
use App\Catalog\Type\Infrastructure\Persistence\InMemoryTypeRepository;
use App\Shared\Domain\Bus\Event\EventBus;
use App\Tests\Mother\Catalog\Product\CreateProductCommandMother;
use App\Tests\Mother\Catalog\Product\ProductMother;
use App\Tests\Mother\Catalog\Type\TypeMother;
use PHPUnit\Framework\TestCase;

final class CreateProductCommandHandlerTest extends TestCase
{
    public function testCreatesValidProduct(): void
    {
        $command = CreateProductCommandMother::create();
        $product = ProductMother::fromCommand($command);
        $type = TypeMother::create(id: new TypeId($command->typeId()));

        $types = new InMemoryTypeRepository();
        $types->save($type);

        $repository = new InMemoryProductRepository();

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->once())
            ->method('publish')
            ->with($this->callback(
                static fn(ProductCreatedDomainEvent $event): bool => $event->aggregateId() === $product->id()->value()
                    && 'product.created' === $event::eventName(),
            ));

        $this->handler($repository, $types, $eventBus)->__invoke($command);

        $saved = $repository->search(new ProductId($command->id()));
        self::assertNotNull($saved);
        self::assertTrue($saved->id()->equals($product->id()));
        self::assertTrue($saved->typeId()->equals($product->typeId()));
        self::assertTrue($saved->title()->equals($product->title()));
        self::assertTrue($saved->listPrice()->equals($product->listPrice()));
    }

    public function testFailsWhenTypeDoesNotExist(): void
    {
        $command = CreateProductCommandMother::create();

        $types = new InMemoryTypeRepository();
        $repository = new InMemoryProductRepository();

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $this->expectException(TypeNotExists::class);
        $this->handler($repository, $types, $eventBus)->__invoke($command);
    }

    private function handler(
        InMemoryProductRepository $repository,
        InMemoryTypeRepository $types,
        EventBus $eventBus,
    ): CreateProductCommandHandler {
        return new CreateProductCommandHandler(new ProductCreator($repository, $types, $eventBus));
    }
}
