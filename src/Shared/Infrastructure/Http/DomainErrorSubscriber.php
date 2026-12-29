<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use App\Shared\Domain\DomainError;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class DomainErrorSubscriber implements EventSubscriberInterface
{
    /** @param iterable<HttpErrorStatuses> $statusMaps */
    public function __construct(
        private readonly iterable $statusMaps,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => 'onException',
        ];
    }

    public function onException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof DomainError) {
            return;
        }

        $status = $this->statusOf($exception);
        if ($status === null) {
            return;
        }

        $this->setErrorResponse(
            $event,
            $exception,
            $status,
        );
    }

    private function statusOf(DomainError $exception): ?int
    {
        foreach ($this->statusMaps as $statusMap) {
            $status = $statusMap->statusOf($exception);
            if ($status !== null) {
                return $status;
            }
        }

        return null;
    }

    private function setErrorResponse(ExceptionEvent $event, DomainError $exception, int $status): void
    {
        $event->setResponse(
            new JsonResponse([
                'error' => $exception->errorCode(),
            ], $status),
        );
    }
}
