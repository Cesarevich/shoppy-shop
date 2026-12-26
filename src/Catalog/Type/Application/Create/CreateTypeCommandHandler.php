<?php

declare(strict_types=1);

namespace App\Catalog\Type\Application\Create;

use App\Catalog\Type\Domain\ValueObject\TypeCode;
use App\Catalog\Type\Domain\ValueObject\TypeId;
use App\Catalog\Type\Domain\ValueObject\TypeTitle;
use App\Shared\Domain\Bus\Command\CommandHandler;
use App\Shared\Domain\Bus\Event\EventBus;

final readonly class CreateTypeCommandHandler implements CommandHandler
{
    public function __construct(
        private TypeCreator $creator,
        private EventBus $bus,
    ) {}

    public function __invoke(CreateTypeCommand $command): void
    {
        $type = $this->creator->__invoke(
            new TypeId($command->id()),
            new TypeCode($command->code()),
            new TypeTitle($command->title()),
        );

        $this->bus->publish(...$type->pullDomainEvents());
    }
}
