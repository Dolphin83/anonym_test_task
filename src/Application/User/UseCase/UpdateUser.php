<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\User\UseCase;

use MK\UserManagement\Application\Port\Clock;
use MK\UserManagement\Application\Port\DomainEventDispatcher;
use MK\UserManagement\Application\Port\UserRepository;
use MK\UserManagement\Application\User\Command\UpdateUserCommand;
use MK\UserManagement\Application\User\Exception\EmailNotUnique;
use MK\UserManagement\Application\User\Exception\UserNameNotUnique;
use MK\UserManagement\Application\User\Exception\UserNotFound;
use MK\UserManagement\Domain\User\Policy\BannedWordsProvider;
use MK\UserManagement\Domain\User\Policy\UnreliableEmailDomainProvider;
use MK\UserManagement\Domain\User\ValueObject\EmailAddress;
use MK\UserManagement\Domain\User\ValueObject\UserId;
use MK\UserManagement\Domain\User\ValueObject\UserName;

final readonly class UpdateUser
{
    public function __construct(
        private UserRepository $users,
        private Clock $clock,
        private DomainEventDispatcher $events,
        private BannedWordsProvider $bannedWords,
        private UnreliableEmailDomainProvider $unreliableDomains,
    ) {
    }

    public function execute(UpdateUserCommand $command): void
    {
        $id = new UserId($command->id);
        $user = $this->users->findById($id);

        if ($user === null) {
            throw new UserNotFound('User not found.');
        }

        $newName = null;
        if ($command->name !== null) {
            $newName = UserName::fromString($command->name, $this->bannedWords);
            if (!$user->name()->equals($newName) && $this->users->existsByName($newName, $id)) {
                throw new UserNameNotUnique('User name must be unique.');
            }
        }

        $newEmail = null;
        if ($command->email !== null) {
            $newEmail = EmailAddress::fromString($command->email, $this->unreliableDomains);
            if (!$user->email()->equals($newEmail) && $this->users->existsByEmail($newEmail, $id)) {
                throw new EmailNotUnique('Email must be unique.');
            }
        }

        $notes = $command->notesProvided ? $command->notes : $user->notes();

        $user->applyChanges(
            name: $newName,
            email: $newEmail,
            notes: $notes,
            occurredAt: $this->clock->nowUtc(),
        );

        $this->users->save($user);
        $this->events->dispatch(...$user->releaseEvents());
    }
}
