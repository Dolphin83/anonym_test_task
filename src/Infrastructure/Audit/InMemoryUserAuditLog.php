<?php

declare(strict_types=1);

namespace MK\UserManagement\Infrastructure\Audit;

final class InMemoryUserAuditLog
{
    /**
     * @var list<AuditEntry>
     */
    private array $entries = [];

    public function append(AuditEntry $entry): void
    {
        $this->entries[] = $entry;
    }

    /**
     * @return list<AuditEntry>
     */
    public function entries(): array
    {
        return $this->entries;
    }
}
