<?php

declare(strict_types=1);

use MK\UserManagement\Application\User\Command\CreateUserCommand;
use MK\UserManagement\Application\User\Query\GetUserQuery;
use MK\UserManagement\Application\User\UseCase\CreateUser;
use MK\UserManagement\Application\User\UseCase\GetUser;
use MK\UserManagement\Infrastructure\DomainEvent\InMemoryDomainEventDispatcher;
use MK\UserManagement\Infrastructure\Persistence\InMemoryUserRepository;
use MK\UserManagement\Infrastructure\Policy\InMemoryBannedWordsProvider;
use MK\UserManagement\Infrastructure\Policy\InMemoryUnreliableEmailDomainProvider;
use Tests\Support\FixedClock;

it('returns user view', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));

    $create = new CreateUser(
        users: $repo,
        clock: $clock,
        events: $dispatcher,
        bannedWords: new InMemoryBannedWordsProvider([]),
        unreliableDomains: new InMemoryUnreliableEmailDomainProvider([]),
    );

    $id = $create->execute(new CreateUserCommand('abc12345', 'user@example.com', 'note'));

    $get = new GetUser($repo);
    $view = $get->execute(new GetUserQuery($id));

    expect($view->id)->toBe($id);
    expect($view->name)->toBe('abc12345');
    expect($view->email)->toBe('user@example.com');
    expect($view->notes)->toBe('note');
});
