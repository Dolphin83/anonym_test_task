<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\Port;

use DateTimeImmutable;

interface Clock
{
    public function nowUtc(): DateTimeImmutable;
}
