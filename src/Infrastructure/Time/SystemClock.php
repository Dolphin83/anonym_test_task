<?php

declare(strict_types=1);

namespace MK\UserManagement\Infrastructure\Time;

use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;
use MK\UserManagement\Application\Port\Clock;

final class SystemClock implements Clock
{
    /**
     * @throws DateMalformedStringException
     */
    public function nowUtc(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
