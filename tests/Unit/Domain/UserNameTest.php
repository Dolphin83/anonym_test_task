<?php

declare(strict_types=1);

use MK\UserManagement\Domain\User\Exception\InvalidUserName;
use MK\UserManagement\Domain\User\Exception\UserNameContainsBannedWord;
use MK\UserManagement\Domain\User\ValueObject\UserName;
use Tests\Support\Policy\StaticBannedWordsProvider;

it('accepts valid lowercase alnum name with length >= 8', function (): void {
    $provider = new StaticBannedWordsProvider([]);

    $name = UserName::fromString('abc12345', $provider);

    expect($name->value())->toBe('abc12345');
});

it('rejects invalid characters and uppercase', function (): void {
    $provider = new StaticBannedWordsProvider([]);

    UserName::fromString('Abc12345', $provider);
})->throws(InvalidUserName::class);

it('rejects too short name', function (): void {
    $provider = new StaticBannedWordsProvider([]);

    UserName::fromString('abc1234', $provider);
})->throws(InvalidUserName::class);

it('rejects banned word as whole word segment', function (): void {
    $provider = new StaticBannedWordsProvider(['admin']);

    UserName::fromString('admin1234', $provider);
})->throws(UserNameContainsBannedWord::class);

it('does not reject when banned word is not a whole segment', function (): void {
    $provider = new StaticBannedWordsProvider(['admin']);

    $name = UserName::fromString('superadmin1', $provider);

    expect($name->value())->toBe('superadmin1');
});
