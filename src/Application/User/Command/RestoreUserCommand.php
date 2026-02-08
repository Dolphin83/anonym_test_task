<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\User\Command;

final readonly class RestoreUserCommand
{
    public function __construct(public int $id)
    {
    }
}
