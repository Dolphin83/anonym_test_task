<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\Port;

use MK\UserManagement\Domain\Shared\DomainEvent;

interface DomainEventDispatcher
{
    public function dispatch(DomainEvent ...$events): void;
}
