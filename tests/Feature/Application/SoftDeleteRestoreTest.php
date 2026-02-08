<?php

declare(strict_types=1);

use MK\UserManagement\Application\User\Command\CreateUserCommand;
use MK\UserManagement\Application\User\Command\RestoreUserCommand;
use MK\UserManagement\Application\User\Command\SoftDeleteUserCommand;
use MK\UserManagement\Application\User\UseCase\CreateUser;
use MK\UserManagement\Application\User\UseCase\RestoreUser;
use MK\UserManagement\Application\User\UseCase\SoftDeleteUser;
use MK\UserManagement\Domain\User\Event\UserRestored;
use MK\UserManagement\Domain\User\Event\UserSoftDeleted;
use MK\UserManagement\Infrastructure\DomainEvent\InMemoryDomainEventDispatcher;
use MK\UserManagement\Infrastructure\Persistence\InMemoryUserRepository;
use MK\UserManagement\Infrastructure\Policy\InMemoryBannedWordsProvider;
use MK\UserManagement\Infrastructure\Policy\InMemoryUnreliableEmailDomainProvider;
use Tests\Support\FixedClock;

it('soft deletes and restores user and dispatches events', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));
    $bannedWords = new InMemoryBannedWordsProvider([]);
    $unreliableDomains = new InMemoryUnreliableEmailDomainProvider([]);

    $create = new CreateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $id = $create->execute(new CreateUserCommand('abc12345', 'user@example.com'));

    $clock->setNow(new DateTimeImmutable('2026-01-02 10:00:00+00:00'));
    $delete = new SoftDeleteUser($repo, $clock, $dispatcher);
    $delete->execute(new SoftDeleteUserCommand($id));

    $clock->setNow(new DateTimeImmutable('2026-01-03 10:00:00+00:00'));
    $restore = new RestoreUser($repo, $clock, $dispatcher);
    $restore->execute(new RestoreUserCommand($id));

    $events = $dispatcher->dispatchedEvents();
    expect($events)->toHaveCount(3);
    expect($events[1])->toBeInstanceOf(UserSoftDeleted::class);
    expect($events[2])->toBeInstanceOf(UserRestored::class);
});
