<?php

declare(strict_types=1);

namespace MK\UserManagement\Infrastructure\Persistence;

use MK\UserManagement\Application\Port\UserRepository;
use MK\UserManagement\Domain\User\User;
use MK\UserManagement\Domain\User\ValueObject\EmailAddress;
use MK\UserManagement\Domain\User\ValueObject\UserId;
use MK\UserManagement\Domain\User\ValueObject\UserName;

final class InMemoryUserRepository implements UserRepository
{
    /**
     * @var array<int, User>
     */
    private array $users = [];

    private int $nextId = 1;

    public function nextId(): UserId
    {
        return new UserId($this->nextId++);
    }

    public function save(User $user): void
    {
        $this->users[$user->id()->toInt()] = $user;
    }

    public function findById(UserId $id): ?User
    {
        return $this->users[$id->toInt()] ?? null;
    }

    public function existsByName(UserName $name, ?UserId $excludeId = null): bool
    {
        foreach ($this->users as $user) {
            if ($excludeId !== null && $user->id()->equals($excludeId)) {
                continue;
            }

            if ($user->name()->equals($name)) {
                return true;
            }
        }

        return false;
    }

    public function existsByEmail(EmailAddress $email, ?UserId $excludeId = null): bool
    {
        foreach ($this->users as $user) {
            if ($excludeId !== null && $user->id()->equals($excludeId)) {
                continue;
            }

            if ($user->email()->equals($email)) {
                return true;
            }
        }

        return false;
    }
}
