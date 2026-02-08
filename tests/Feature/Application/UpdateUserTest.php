<?php

declare(strict_types=1);

use MK\UserManagement\Application\User\Command\CreateUserCommand;
use MK\UserManagement\Application\User\Command\SoftDeleteUserCommand;
use MK\UserManagement\Application\User\Command\UpdateUserCommand;
use MK\UserManagement\Application\User\Exception\EmailNotUnique;
use MK\UserManagement\Application\User\Exception\UserNameNotUnique;
use MK\UserManagement\Application\User\Exception\UserNotFound;
use MK\UserManagement\Application\User\UseCase\CreateUser;
use MK\UserManagement\Application\User\UseCase\SoftDeleteUser;
use MK\UserManagement\Application\User\UseCase\UpdateUser;
use MK\UserManagement\Domain\User\Event\UserUpdated;
use MK\UserManagement\Domain\User\Exception\CannotUpdateDeletedUser;
use MK\UserManagement\Domain\User\ValueObject\UserId;
use MK\UserManagement\Infrastructure\DomainEvent\InMemoryDomainEventDispatcher;
use MK\UserManagement\Infrastructure\Persistence\InMemoryUserRepository;
use MK\UserManagement\Infrastructure\Policy\InMemoryBannedWordsProvider;
use MK\UserManagement\Infrastructure\Policy\InMemoryUnreliableEmailDomainProvider;
use Tests\Support\FixedClock;

it('updates user and dispatches UserUpdated with changed fields', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));
    $bannedWords = new InMemoryBannedWordsProvider([]);
    $unreliableDomains = new InMemoryUnreliableEmailDomainProvider([]);

    $create = new CreateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $id = $create->execute(new CreateUserCommand('abc12345', 'user@example.com'));

    $clock->setNow(new DateTimeImmutable('2026-01-02 10:00:00+00:00'));
    $update = new UpdateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $update->execute(new UpdateUserCommand($id, name: 'zzz99999', notesProvided: true, notes: 'hello'));

    $events = $dispatcher->dispatchedEvents();
    expect($events)->toHaveCount(2);

    expect($events[1])->toBeInstanceOf(UserUpdated::class);

    /** @var UserUpdated $updated */
    $updated = $events[1];
    expect($updated->changedFields)->toContain('name');
    expect($updated->changedFields)->toContain('notes');
});

it('throws when user does not exist', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));
    $bannedWords = new InMemoryBannedWordsProvider([]);
    $unreliableDomains = new InMemoryUnreliableEmailDomainProvider([]);

    $update = new UpdateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $update->execute(new UpdateUserCommand(123, name: 'abc12345'));
})->throws(UserNotFound::class);

it('rejects update when name is not unique', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));
    $bannedWords = new InMemoryBannedWordsProvider([]);
    $unreliableDomains = new InMemoryUnreliableEmailDomainProvider([]);

    $create = new CreateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $id1 = $create->execute(new CreateUserCommand('abc12345', 'user1@example.com'));
    $create->execute(new CreateUserCommand('zzz99999', 'user2@example.com'));

    $update = new UpdateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $update->execute(new UpdateUserCommand($id1, name: 'zzz99999'));
})->throws(UserNameNotUnique::class);

it('rejects update when email is not unique (case-insensitive)', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));
    $bannedWords = new InMemoryBannedWordsProvider([]);
    $unreliableDomains = new InMemoryUnreliableEmailDomainProvider([]);

    $create = new CreateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $id1 = $create->execute(new CreateUserCommand('abc12345', 'user1@example.com'));
    $create->execute(new CreateUserCommand('zzz99999', 'user2@example.com'));

    $update = new UpdateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $update->execute(new UpdateUserCommand($id1, email: 'USER2@EXAMPLE.COM'));
})->throws(EmailNotUnique::class);

it('does not re-check uniqueness when email stays effectively the same', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));
    $bannedWords = new InMemoryBannedWordsProvider([]);
    $unreliableDomains = new InMemoryUnreliableEmailDomainProvider([]);

    $create = new CreateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $id1 = $create->execute(new CreateUserCommand('abc12345', 'User@Example.com'));
    $create->execute(new CreateUserCommand('zzz99999', 'other@example.com'));

    $update = new UpdateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $update->execute(new UpdateUserCommand($id1, email: 'user@example.com'));

    $events = $dispatcher->dispatchedEvents();
    expect($events)->toHaveCount(2);
});

it('clears notes when notesProvided is true and notes is null', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));
    $bannedWords = new InMemoryBannedWordsProvider([]);
    $unreliableDomains = new InMemoryUnreliableEmailDomainProvider([]);

    $create = new CreateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $id = $create->execute(new CreateUserCommand('abc12345', 'user@example.com', 'note'));

    $update = new UpdateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $update->execute(new UpdateUserCommand($id, notesProvided: true, notes: null));

    $user = $repo->findById(new UserId($id));
    expect($user?->notes())->toBeNull();
});

it('rejects update when user is soft-deleted', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));
    $bannedWords = new InMemoryBannedWordsProvider([]);
    $unreliableDomains = new InMemoryUnreliableEmailDomainProvider([]);

    $create = new CreateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $id = $create->execute(new CreateUserCommand('abc12345', 'user@example.com'));

    $clock->setNow(new DateTimeImmutable('2026-01-02 10:00:00+00:00'));
    (new SoftDeleteUser($repo, $clock, $dispatcher))->execute(new SoftDeleteUserCommand($id));

    $clock->setNow(new DateTimeImmutable('2026-01-03 10:00:00+00:00'));
    $update = new UpdateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $update->execute(new UpdateUserCommand($id, name: 'zzz99999'));
})->throws(CannotUpdateDeletedUser::class);
