<?php

declare(strict_types=1);

use MK\UserManagement\Application\User\Command\CreateUserCommand;
use MK\UserManagement\Application\User\Command\RestoreUserCommand;
use MK\UserManagement\Application\User\Command\SoftDeleteUserCommand;
use MK\UserManagement\Application\User\Command\UpdateUserCommand;
use MK\UserManagement\Application\User\UseCase\CreateUser;
use MK\UserManagement\Application\User\UseCase\RestoreUser;
use MK\UserManagement\Application\User\UseCase\SoftDeleteUser;
use MK\UserManagement\Application\User\UseCase\UpdateUser;
use MK\UserManagement\Domain\Shared\DomainEvent;
use MK\UserManagement\Infrastructure\Audit\InMemoryUserAuditLog;
use MK\UserManagement\Infrastructure\Audit\UserAuditLogSubscriber;
use MK\UserManagement\Infrastructure\DomainEvent\InMemoryDomainEventDispatcher;
use MK\UserManagement\Infrastructure\Persistence\InMemoryUserRepository;
use MK\UserManagement\Infrastructure\Policy\InMemoryBannedWordsProvider;
use MK\UserManagement\Infrastructure\Policy\InMemoryUnreliableEmailDomainProvider;
use Tests\Support\FixedClock;

it('writes audit entries for each user change', function (): void {
    $repo = new InMemoryUserRepository();
    $dispatcher = new InMemoryDomainEventDispatcher();
    $clock = new FixedClock(new DateTimeImmutable('2026-01-01 10:00:00+00:00'));
    $bannedWords = new InMemoryBannedWordsProvider([]);
    $unreliableDomains = new InMemoryUnreliableEmailDomainProvider([]);

    $auditLog = new InMemoryUserAuditLog();
    $dispatcher->listen(DomainEvent::class, new UserAuditLogSubscriber($auditLog));

    $create = new CreateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $id = $create->execute(new CreateUserCommand('abc12345', 'user@example.com'));

    $clock->setNow(new DateTimeImmutable('2026-01-02 10:00:00+00:00'));
    $update = new UpdateUser($repo, $clock, $dispatcher, $bannedWords, $unreliableDomains);
    $update->execute(new UpdateUserCommand($id, name: 'zzz99999'));

    $clock->setNow(new DateTimeImmutable('2026-01-03 10:00:00+00:00'));
    (new SoftDeleteUser($repo, $clock, $dispatcher))->execute(new SoftDeleteUserCommand($id));

    $clock->setNow(new DateTimeImmutable('2026-01-04 10:00:00+00:00'));
    (new RestoreUser($repo, $clock, $dispatcher))->execute(new RestoreUserCommand($id));

    $entries = $auditLog->entries();
    expect($entries)->toHaveCount(4);
    expect($entries[0]->userId)->toBe($id);
});
