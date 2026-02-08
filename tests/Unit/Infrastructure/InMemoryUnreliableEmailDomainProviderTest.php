<?php

declare(strict_types=1);

use MK\UserManagement\Infrastructure\Policy\InMemoryUnreliableEmailDomainProvider;

it('matches unreliable domains case-insensitively', function (): void {
    $provider = new InMemoryUnreliableEmailDomainProvider(['Mailinator.com']);

    expect($provider->isUnreliable('mailinator.com'))->toBeTrue();
    expect($provider->isUnreliable('MAILINATOR.COM'))->toBeTrue();
});

it('returns false for domains not in list', function (): void {
    $provider = new InMemoryUnreliableEmailDomainProvider(['mailinator.com']);

    expect($provider->isUnreliable('example.com'))->toBeFalse();
});
