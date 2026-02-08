<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User\Event;

use DateTimeImmutable;
use MK\UserManagement\Domain\Shared\DomainEvent;
use MK\UserManagement\Domain\User\ValueObject\UserId;

final readonly class UserUpdated implements DomainEvent
{
    /**
     * @param list<string> $changedFields
     */
    public function __construct(
        public UserId $userId,
        private DateTimeImmutable $occurredAt,
        public array $changedFields,
    ) {
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
