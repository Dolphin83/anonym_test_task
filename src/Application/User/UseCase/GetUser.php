<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\User\UseCase;

use MK\UserManagement\Application\Port\UserRepository;
use MK\UserManagement\Application\User\Exception\UserNotFound;
use MK\UserManagement\Application\User\Query\GetUserQuery;
use MK\UserManagement\Application\User\View\UserView;
use MK\UserManagement\Domain\User\ValueObject\UserId;

final readonly class GetUser
{
    public function __construct(private UserRepository $users)
    {
    }

    public function execute(GetUserQuery $query): UserView
    {
        $id = new UserId($query->id);
        $user = $this->users->findById($id);

        if ($user === null) {
            throw new UserNotFound('User not found.');
        }

        return new UserView(
            id: $user->id()->toInt(),
            name: $user->name()->value(),
            email: $user->email()->value(),
            createdAt: $user->createdAt(),
            deletedAt: $user->deletedAt(),
            notes: $user->notes(),
        );
    }
}
