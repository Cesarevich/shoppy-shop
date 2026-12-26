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
use App\Tests\Mother\Catalog\Product\CreateProductCommandMother;
use App\Tests\Mother\Catalog\Product\ProductMother;
use App\Tests\Mother\Catalog\Type\TypeMother;
use App\Tests\Shared\Bus\Event\RecordingEventBus;
use PHPUnit\Framework\TestCase;

final class CreateProductCommandHandlerTest extends TestCase
{
    private InMemoryProductRepository $productRepository;

    private InMemoryTypeRepository $typeRepository;

    private RecordingEventBus $eventBus;

    private CreateProductCommandHandler $handler;

    protected function setUp(): void
    {
        $this->productRepository = new InMemoryProductRepository();
        $this->typeRepository = new InMemoryTypeRepository();
        $this->eventBus = new RecordingEventBus();
        $this->handler = new CreateProductCommandHandler(
            new ProductCreator($this->productRepository, $this->typeRepository),
            $this->eventBus,
        );
    }

    public function testCreatesValidProduct(): void
    {
        $command = CreateProductCommandMother::create();
        $product = ProductMother::fromCommand($command);
        $this->generatePersistedType(new TypeId($command->typeId()));

        $this->handler->__invoke($command);

        $saved = $this->productRepository->search(new ProductId($command->id()));
        self::assertNotNull($saved);
        self::assertTrue($saved->id()->equals($product->id()));
        self::assertTrue($saved->typeId()->equals($product->typeId()));
        self::assertTrue($saved->title()->equals($product->title()));
        self::assertTrue($saved->listPrice()->equals($product->listPrice()));

        $events = $this->eventBus->published();
        self::assertCount(1, $events);
        self::assertTrue(ProductCreatedDomainEvent::fromProduct($product)->equals($events[0]));
    }

    public function testFailsWhenTypeDoesNotExist(): void
    {
        $command = CreateProductCommandMother::create();

        try {
            $this->handler->__invoke($command);
            self::fail('Expected TypeNotExists');
        } catch (TypeNotExists) {
        }

        self::assertNull($this->productRepository->search(new ProductId($command->id())));
        self::assertSame([], $this->eventBus->published());
    }

    private function generatePersistedType(TypeId $typeId): void
    {
        $this->typeRepository->save(TypeMother::create(id: $typeId));
    }
}
