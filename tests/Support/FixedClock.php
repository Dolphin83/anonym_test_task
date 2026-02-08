<?php

declare(strict_types=1);

namespace Tests\Support;

use DateTimeImmutable;
use MK\UserManagement\Application\Port\Clock;

final class FixedClock implements Clock
{
    public function __construct(private DateTimeImmutable $now)
    {
    }

    public function nowUtc(): DateTimeImmutable
    {
        return $this->now;
    }

    public function setNow(DateTimeImmutable $now): void
    {
        $this->now = $now;
    }
}
