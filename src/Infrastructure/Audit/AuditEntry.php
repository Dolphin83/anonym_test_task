<?php

declare(strict_types=1);

namespace MK\UserManagement\Infrastructure\Audit;

use DateTimeImmutable;

final readonly class AuditEntry
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public string $eventType,
        public int $userId,
        public DateTimeImmutable $occurredAt,
        public array $payload = [],
    ) {
    }
}
