<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\User\View;

use DateTimeImmutable;

final readonly class UserView
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $deletedAt,
        public ?string $notes,
    ) {
    }
}
