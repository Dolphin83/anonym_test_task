<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\User\UseCase;

use MK\UserManagement\Application\Port\Clock;
use MK\UserManagement\Application\Port\DomainEventDispatcher;
use MK\UserManagement\Application\Port\UserRepository;
use MK\UserManagement\Application\User\Command\SoftDeleteUserCommand;
use MK\UserManagement\Application\User\Exception\UserNotFound;
use MK\UserManagement\Domain\User\ValueObject\UserId;

final readonly class SoftDeleteUser
{
    public function __construct(
        private UserRepository $users,
        private Clock $clock,
        private DomainEventDispatcher $events,
    ) {
    }

    public function execute(SoftDeleteUserCommand $command): void
    {
        $id = new UserId($command->id);
        $user = $this->users->findById($id);

        if ($user === null) {
            throw new UserNotFound('User not found.');
        }

        $user->softDelete($this->clock->nowUtc());

        $this->users->save($user);
        $this->events->dispatch(...$user->releaseEvents());
    }
}
