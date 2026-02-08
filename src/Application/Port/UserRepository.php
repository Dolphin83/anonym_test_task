<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\Port;

use MK\UserManagement\Domain\User\User;
use MK\UserManagement\Domain\User\ValueObject\EmailAddress;
use MK\UserManagement\Domain\User\ValueObject\UserId;
use MK\UserManagement\Domain\User\ValueObject\UserName;

interface UserRepository
{
    public function nextId(): UserId;

    public function save(User $user): void;

    public function findById(UserId $id): ?User;

    public function existsByName(UserName $name, ?UserId $excludeId = null): bool;

    public function existsByEmail(EmailAddress $email, ?UserId $excludeId = null): bool;
}
