<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Product\Application\Change;

use App\Catalog\Product\Application\Change\ChangeProductCommandHandler;
use App\Catalog\Product\Application\Change\ProductChanger;
use App\Catalog\Product\Domain\Event\ProductChangedDomainEvent;
use App\Catalog\Product\Domain\Exception\ProductNotExists;
use App\Catalog\Product\Infrastructure\Persistence\InMemoryProductRepository;
use App\Shared\Domain\Bus\Event\EventBus;
use App\Tests\Mother\Catalog\Product\ChangeProductCommandMother;
use App\Tests\Mother\Catalog\Product\ProductMother;
use PHPUnit\Framework\TestCase;

final class ChangeProductCommandHandlerTest extends TestCase
{
    public function testChangesExistingProduct(): void
    {
        $existing = ProductMother::create();
        $command = ChangeProductCommandMother::create(
            id: $existing->id()->value(),
            title: 'Clean Architecture revised',
        );

        $repository = new InMemoryProductRepository();
        $repository->save($existing);

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->once())
            ->method('publish')
            ->with($this->callback(
                static fn(ProductChangedDomainEvent $event): bool => $event->aggregateId() === $existing->id()->value()
                    && 'product.changed' === $event::eventName(),
            ));

        $this->handler($repository, $eventBus)->__invoke($command);

        $saved = $repository->search($existing->id());
        self::assertNotNull($saved);
        self::assertTrue($saved->id()->equals($existing->id()));
        self::assertTrue($saved->typeId()->equals($existing->typeId()));
        self::assertSame($command->title(), $saved->title()->value());
        self::assertSame($command->year(), $saved->year()?->value());
        self::assertSame($existing->listingStatus(), $saved->listingStatus());
    }

    public function testFailsWhenProductDoesNotExist(): void
    {
        $command = ChangeProductCommandMother::create();
        $repository = new InMemoryProductRepository();

        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $this->expectException(ProductNotExists::class);
        $this->handler($repository, $eventBus)->__invoke($command);
    }

    private function handler(
        InMemoryProductRepository $repository,
        EventBus $eventBus,
    ): ChangeProductCommandHandler {
        return new ChangeProductCommandHandler(new ProductChanger($repository), $eventBus);
    }
}
