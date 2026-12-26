<?php

declare(strict_types=1);

namespace App\Tests\Unit\Catalog\Type\Application\Create;

use App\Catalog\Type\Application\Create\CreateTypeCommandHandler;
use App\Catalog\Type\Application\Create\TypeCreator;
use App\Catalog\Type\Domain\Event\TypeCreatedDomainEvent;
use App\Catalog\Type\Domain\Exception\TypeAlreadyExists;
use App\Catalog\Type\Domain\Exception\TypeCodeAlreadyExists;
use App\Catalog\Type\Domain\ValueObject\TypeCode;
use App\Catalog\Type\Domain\ValueObject\TypeId;
use App\Catalog\Type\Infrastructure\Persistence\InMemoryTypeRepository;
use App\Shared\Domain\Bus\Event\EventBus;
use App\Tests\Mother\Catalog\Type\CreateTypeCommandMother;
use App\Tests\Mother\Catalog\Type\TypeMother;
use PHPUnit\Framework\TestCase;

final class CreateTypeCommandHandlerTest extends TestCase
{
    public function testCreatesValidType(): void
    {
        $type = TypeMother::create();
        $command = CreateTypeCommandMother::create(
            $type->id()->value(),
        );
        $repository = new InMemoryTypeRepository();
        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->once())
            ->method('publish')
            ->with($this->callback(
                static fn(TypeCreatedDomainEvent $event): bool => $event->aggregateId() === $type->id()->value()
                    && 'type.created' === $event::eventName(),
            ));

        $this->handler(new TypeCreator($repository), $eventBus)->__invoke($command);
        $savedType = $repository->search(new TypeId($command->id()));
        self::assertNotNull($savedType);
        self::assertSame($command->id(), $savedType->id()->value());
        self::assertSame($command->code(), $savedType->code()->value());
        self::assertSame($command->title(), $savedType->title()->value());
    }

    public function testFailsWhenTypeAlreadyExists(): void
    {
        $existing = TypeMother::create();
        $command = CreateTypeCommandMother::create(
            $existing->id()->value(),
            'socks',
        );
        $repository = new InMemoryTypeRepository();
        $repository->save($existing);
        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $this->expectException(TypeAlreadyExists::class);
        $this->handler(new TypeCreator($repository), $eventBus)->__invoke($command);
    }

    public function testFailsWhenTypeCodeAlreadyExists(): void
    {
        $existing = TypeMother::create(code: new TypeCode('book'));
        $command = CreateTypeCommandMother::create();
        $repository = new InMemoryTypeRepository();
        $repository->save($existing);
        $eventBus = $this->createMock(EventBus::class);
        $eventBus->expects($this->never())->method('publish');

        $this->expectException(TypeCodeAlreadyExists::class);
        $this->handler(new TypeCreator($repository), $eventBus)->__invoke($command);
    }

    private function handler(
        TypeCreator $typeCreator,
        EventBus $eventBus,
    ): CreateTypeCommandHandler {
        return new CreateTypeCommandHandler($typeCreator, $eventBus);
    }
}
