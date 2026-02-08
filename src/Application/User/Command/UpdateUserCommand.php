<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\User\Command;

final readonly class UpdateUserCommand
{
    public function __construct(
        public int $id,
        public ?string $name = null,
        public ?string $email = null,
        public bool $notesProvided = false,
        public ?string $notes = null,
    ) {
    }
}
