<?php

declare(strict_types=1);

use MK\UserManagement\Domain\User\Exception\CannotUpdateDeletedUser;
use MK\UserManagement\Domain\User\Exception\DeletedBeforeCreated;
use MK\UserManagement\Domain\User\Exception\UserAlreadyDeleted;
use MK\UserManagement\Domain\User\Exception\UserNotDeleted;
use MK\UserManagement\Domain\User\User;
use MK\UserManagement\Domain\User\ValueObject\EmailAddress;
use MK\UserManagement\Domain\User\ValueObject\UserId;
use MK\UserManagement\Domain\User\ValueObject\UserName;
use Tests\Support\Policy\StaticBannedWordsProvider;
use Tests\Support\Policy\StaticUnreliableEmailDomainProvider;

it('soft deletes only after createdAt', function (): void {
    $createdAt = new DateTimeImmutable('2026-01-01 10:00:00+00:00');
    $deleteAt = new DateTimeImmutable('2025-12-31 23:59:59+00:00');

    $user = User::create(
        new UserId(1),
        UserName::fromString('abc12345', new StaticBannedWordsProvider([])),
        EmailAddress::fromString('user@example.com', new StaticUnreliableEmailDomainProvider([])),
        $createdAt,
    );

    $user->softDelete($deleteAt);
})->throws(DeletedBeforeCreated::class);

it('prevents deleting twice', function (): void {
    $createdAt = new DateTimeImmutable('2026-01-01 10:00:00+00:00');
    $deleteAt = new DateTimeImmutable('2026-01-02 10:00:00+00:00');

    $user = User::create(
        new UserId(1),
        UserName::fromString('abc12345', new StaticBannedWordsProvider([])),
        EmailAddress::fromString('user@example.com', new StaticUnreliableEmailDomainProvider([])),
        $createdAt,
    );

    $user->softDelete($deleteAt);
    $user->softDelete($deleteAt);
})->throws(UserAlreadyDeleted::class);

it('prevents restoring when not deleted', function (): void {
    $createdAt = new DateTimeImmutable('2026-01-01 10:00:00+00:00');
    $restoreAt = new DateTimeImmutable('2026-01-02 10:00:00+00:00');

    $user = User::create(
        new UserId(1),
        UserName::fromString('abc12345', new StaticBannedWordsProvider([])),
        EmailAddress::fromString('user@example.com', new StaticUnreliableEmailDomainProvider([])),
        $createdAt,
    );

    $user->restore($restoreAt);
})->throws(UserNotDeleted::class);

it('prevents updates when deleted', function (): void {
    $createdAt = new DateTimeImmutable('2026-01-01 10:00:00+00:00');
    $deleteAt = new DateTimeImmutable('2026-01-02 10:00:00+00:00');
    $updateAt = new DateTimeImmutable('2026-01-03 10:00:00+00:00');

    $user = User::create(
        new UserId(1),
        UserName::fromString('abc12345', new StaticBannedWordsProvider([])),
        EmailAddress::fromString('user@example.com', new StaticUnreliableEmailDomainProvider([])),
        $createdAt,
    );
    $user->softDelete($deleteAt);

    $user->applyChanges(
        name: UserName::fromString('zzz99999', new StaticBannedWordsProvider([])),
        email: null,
        notes: null,
        occurredAt: $updateAt,
    );
})->throws(CannotUpdateDeletedUser::class);
