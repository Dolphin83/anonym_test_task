<?php

declare(strict_types=1);

namespace MK\UserManagement\Infrastructure\DomainEvent;

use MK\UserManagement\Application\Port\DomainEventDispatcher;
use MK\UserManagement\Domain\Shared\DomainEvent;

final class InMemoryDomainEventDispatcher implements DomainEventDispatcher
{
    /**
     * @var list<DomainEvent>
     */
    private array $dispatchedEvents = [];

    /**
     * @var array<class-string, list<callable(DomainEvent): void>>
     */
    private array $listeners = [];

    public function dispatch(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->dispatchedEvents[] = $event;

            foreach ($this->listeners as $type => $listeners) {
                if (!$event instanceof $type) {
                    continue;
                }

                foreach ($listeners as $listener) {
                    $listener($event);
                }
            }
        }
    }

    /**
     * @param class-string                $eventType
     * @param callable(DomainEvent): void $listener
     */
    public function listen(string $eventType, callable $listener): void
    {
        $this->listeners[$eventType] ??= [];
        $this->listeners[$eventType][] = $listener;
    }

    /**
     * @return list<DomainEvent>
     */
    public function dispatchedEvents(): array
    {
        return $this->dispatchedEvents;
    }
}
