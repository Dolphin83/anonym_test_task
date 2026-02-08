<?php

declare(strict_types=1);

use MK\UserManagement\Application\User\Command\CreateUserCommand;
use MK\UserManagement\Application\User\Exception\EmailNotUnique;
use MK\UserManagement\Application\User\Exception\UserNameNotUnique;
use MK\UserManagement\Application\User\UseCase\CreateUser;
use MK\UserManagement\Domain\User\Event\UserCreated;
use MK\UserManagement\Domain\User\Exception\EmailDomainUnreliable;
use MK\UserManagement\Domain\User\Exception\UserNameContainsBannedWord;
use MK\UserManagement\Domain\User\ValueObject\UserId;
use MK\UserManagement\Infrastructure\DomainEvent\InMemoryDomainEventDispatcher;
use MK\UserManagement\Infrastructure\Persistence\InMemoryUserRepository;
use MK\UserManagement\Infrastructure\Policy\InMemoryBannedWordsProvider;
use MK\UserManagement\Infrastructure\Policy\InMemoryUnreliableEmailDomainProvider;
use Tests\Support\FixedClock;

it('creates user and dispatches UserCreated', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));

    $useCase = new CreateUser(
        users: $repo,
        clock: $clock,
        events: $dispatcher,
        bannedWords: new InMemoryBannedWordsProvider([]),
        unreliableDomains: new InMemoryUnreliableEmailDomainProvider([]),
    );

    $id = $useCase->execute(new CreateUserCommand('abc12345', 'user@example.com', 'note'));

    expect($id)->toBeInt();
    expect($repo->findById(new UserId($id)))->not->toBeNull();

    $events = $dispatcher->dispatchedEvents();
    expect($events)->toHaveCount(1);
    expect($events[0])->toBeInstanceOf(UserCreated::class);
});

it('rejects non-unique user name', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));

    $useCase = new CreateUser(
        users: $repo,
        clock: $clock,
        events: $dispatcher,
        bannedWords: new InMemoryBannedWordsProvider([]),
        unreliableDomains: new InMemoryUnreliableEmailDomainProvider([]),
    );

    $useCase->execute(new CreateUserCommand('abc12345', 'user1@example.com'));
    $useCase->execute(new CreateUserCommand('abc12345', 'user2@example.com'));
})->throws(UserNameNotUnique::class);

it('rejects non-unique email (case-insensitive)', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));

    $useCase = new CreateUser(
        users: $repo,
        clock: $clock,
        events: $dispatcher,
        bannedWords: new InMemoryBannedWordsProvider([]),
        unreliableDomains: new InMemoryUnreliableEmailDomainProvider([]),
    );

    $useCase->execute(new CreateUserCommand('abc12345', 'User@Example.com'));
    $useCase->execute(new CreateUserCommand('zzz99999', 'user@example.com'));
})->throws(EmailNotUnique::class);

it('rejects user name containing banned word (whole-word)', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));

    $useCase = new CreateUser(
        users: $repo,
        clock: $clock,
        events: $dispatcher,
        bannedWords: new InMemoryBannedWordsProvider(['admin']),
        unreliableDomains: new InMemoryUnreliableEmailDomainProvider([]),
    );

    $useCase->execute(new CreateUserCommand('admin1234', 'user@example.com'));
})->throws(UserNameContainsBannedWord::class);

it('rejects unreliable email domains', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));

    $useCase = new CreateUser(
        users: $repo,
        clock: $clock,
        events: $dispatcher,
        bannedWords: new InMemoryBannedWordsProvider([]),
        unreliableDomains: new InMemoryUnreliableEmailDomainProvider(['mailinator.com']),
    );

    $useCase->execute(new CreateUserCommand('abc12345', 'user@mailinator.com'));
})->throws(EmailDomainUnreliable::class);
