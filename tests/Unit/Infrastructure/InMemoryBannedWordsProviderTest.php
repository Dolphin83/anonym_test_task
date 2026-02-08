<?php

declare(strict_types=1);

use MK\UserManagement\Infrastructure\Policy\InMemoryBannedWordsProvider;

it('matches banned words case-insensitively', function (): void {
    $provider = new InMemoryBannedWordsProvider(['Admin', 'ROOT']);

    expect($provider->isBannedWord('admin'))->toBeTrue();
    expect($provider->isBannedWord('ADMIN'))->toBeTrue();
    expect($provider->isBannedWord('root'))->toBeTrue();
});

it('returns false for words not in list', function (): void {
    $provider = new InMemoryBannedWordsProvider(['admin']);

    expect($provider->isBannedWord('user'))->toBeFalse();
});
