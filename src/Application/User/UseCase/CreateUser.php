<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\User\UseCase;

use MK\UserManagement\Application\Port\Clock;
use MK\UserManagement\Application\Port\DomainEventDispatcher;
use MK\UserManagement\Application\Port\UserRepository;
use MK\UserManagement\Application\User\Command\CreateUserCommand;
use MK\UserManagement\Application\User\Exception\EmailNotUnique;
use MK\UserManagement\Application\User\Exception\UserNameNotUnique;
use MK\UserManagement\Domain\User\Policy\BannedWordsProvider;
use MK\UserManagement\Domain\User\Policy\UnreliableEmailDomainProvider;
use MK\UserManagement\Domain\User\User;
use MK\UserManagement\Domain\User\ValueObject\EmailAddress;
use MK\UserManagement\Domain\User\ValueObject\UserName;

final readonly class CreateUser
{
    public function __construct(
        private UserRepository $users,
        private Clock $clock,
        private DomainEventDispatcher $events,
        private BannedWordsProvider $bannedWords,
        private UnreliableEmailDomainProvider $unreliableDomains,
    ) {
    }

    public function execute(CreateUserCommand $command): int
    {
        $name = UserName::fromString($command->name, $this->bannedWords);
        $email = EmailAddress::fromString($command->email, $this->unreliableDomains);

        if ($this->users->existsByName($name)) {
            throw new UserNameNotUnique('User name must be unique.');
        }

        if ($this->users->existsByEmail($email)) {
            throw new EmailNotUnique('Email must be unique.');
        }

        $id = $this->users->nextId();
        $user = User::create(
            id: $id,
            name: $name,
            email: $email,
            createdAt: $this->clock->nowUtc(),
            notes: $command->notes,
        );

        $this->users->save($user);
        $this->events->dispatch(...$user->releaseEvents());

        return $id->toInt();
    }
}
