<?php

declare(strict_types=1);

namespace App\Shared\Domain\Bus\Event;

use App\Shared\Domain\ValueObject\SimpleUuid;
use DateTimeImmutable;
use DateTimeInterface;

abstract class DomainEvent
{
    private readonly string $eventId;
    private readonly string $occurredOn;

    public function __construct(
        private readonly string $aggregateId,
        ?string $eventId = null,
        ?string $occurredOn = null,
    ) {
        $this->eventId = $eventId ?? SimpleUuid::random()->value();
        $this->occurredOn = $occurredOn ?? (new DateTimeImmutable())->format(DateTimeInterface::ATOM);
    }

    /**
     * @param array<string, mixed> $body
     */
    abstract public static function fromPrimitives(
        string $aggregateId,
        array $body,
        string $eventId,
        string $occurredOn,
    ): self;

    public function equals(DomainEvent $other): bool
    {
        return $other instanceof static
            && $this->aggregateId() === $other->aggregateId()
            && $this->toPrimitives() === $other->toPrimitives();
    }

    abstract public static function eventName(): string;

    /**
     * Наследник сериализует свои поля в примитивы: так тело события можно
     * передать шине или сохранить без public-геттеров на каждое поле.
     * fromPrimitives собирает событие обратно из этого массива.
     * Сейчас InMemoryEventBus отдаёт подписчику сам объект и toPrimitives не вызывает.
     *
     * @return array<string, mixed>
     */
    abstract public function toPrimitives(): array;

    final public function aggregateId(): string
    {
        return $this->aggregateId;
    }

    final public function eventId(): string
    {
        return $this->eventId;
    }

    final public function occurredOn(): string
    {
        return $this->occurredOn;
    }
}
