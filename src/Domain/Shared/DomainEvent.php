<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\Shared;

use DateTimeImmutable;

interface DomainEvent
{
    public function occurredAt(): DateTimeImmutable;
}
