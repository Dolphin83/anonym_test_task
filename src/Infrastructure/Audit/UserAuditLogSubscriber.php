<?php

declare(strict_types=1);

namespace MK\UserManagement\Infrastructure\Audit;

use MK\UserManagement\Domain\Shared\DomainEvent;
use MK\UserManagement\Domain\User\Event\UserCreated;
use MK\UserManagement\Domain\User\Event\UserRestored;
use MK\UserManagement\Domain\User\Event\UserSoftDeleted;
use MK\UserManagement\Domain\User\Event\UserUpdated;

final readonly class UserAuditLogSubscriber
{
    public function __construct(private InMemoryUserAuditLog $auditLog)
    {
    }

    public function __invoke(DomainEvent $event): void
    {
        if ($event instanceof UserCreated) {
            $this->auditLog->append(new AuditEntry(
                eventType: UserCreated::class,
                userId: $event->userId->toInt(),
                occurredAt: $event->occurredAt(),
            ));

            return;
        }

        if ($event instanceof UserUpdated) {
            $this->auditLog->append(new AuditEntry(
                eventType: UserUpdated::class,
                userId: $event->userId->toInt(),
                occurredAt: $event->occurredAt(),
                payload: ['changedFields' => $event->changedFields],
            ));

            return;
        }

        if ($event instanceof UserSoftDeleted) {
            $this->auditLog->append(new AuditEntry(
                eventType: UserSoftDeleted::class,
                userId: $event->userId->toInt(),
                occurredAt: $event->occurredAt(),
            ));

            return;
        }

        if ($event instanceof UserRestored) {
            $this->auditLog->append(new AuditEntry(
                eventType: UserRestored::class,
                userId: $event->userId->toInt(),
                occurredAt: $event->occurredAt(),
            ));
        }
    }
}
