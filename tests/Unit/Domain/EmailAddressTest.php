<?php

declare(strict_types=1);

use MK\UserManagement\Domain\User\Exception\EmailDomainUnreliable;
use MK\UserManagement\Domain\User\Exception\InvalidEmailAddress;
use MK\UserManagement\Domain\User\ValueObject\EmailAddress;
use Tests\Support\Policy\StaticUnreliableEmailDomainProvider;

it('normalizes email for case-insensitive uniqueness', function (): void {
    $provider = new StaticUnreliableEmailDomainProvider([]);

    $email = EmailAddress::fromString('User@Example.com', $provider);

    expect($email->normalized())->toBe('user@example.com');
    expect($email->domain())->toBe('example.com');
});

it('rejects invalid email format', function (): void {
    $provider = new StaticUnreliableEmailDomainProvider([]);

    EmailAddress::fromString('bad@@example.com', $provider);
})->throws(InvalidEmailAddress::class);

it('rejects unreliable domains by exact match', function (): void {
    $provider = new StaticUnreliableEmailDomainProvider(['mailinator.com']);

    EmailAddress::fromString('foo@mailinator.com', $provider);
})->throws(EmailDomainUnreliable::class);

it('does not reject subdomains when rule is exact match', function (): void {
    $provider = new StaticUnreliableEmailDomainProvider(['mailinator.com']);

    $email = EmailAddress::fromString('foo@sub.mailinator.com', $provider);

    expect($email->domain())->toBe('sub.mailinator.com');
});
