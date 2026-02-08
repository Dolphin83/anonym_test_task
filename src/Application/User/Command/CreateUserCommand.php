<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\User\Command;

final readonly class CreateUserCommand
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $notes = null,
    ) {
    }
}
