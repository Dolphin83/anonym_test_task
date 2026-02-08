<?php

declare(strict_types=1);

use MK\UserManagement\Domain\User\ValueObject\UserId;

it('rejects non-positive user id', function (): void {
    new UserId(0);
})->throws(InvalidArgumentException::class);

it('returns integer value', function (): void {
    $id = new UserId(123);

    expect($id->toInt())->toBe(123);
});

it('compares equality by value', function (): void {
    expect((new UserId(10))->equals(new UserId(10)))->toBeTrue();
    expect((new UserId(10))->equals(new UserId(11)))->toBeFalse();
});

it('casts to string', function (): void {
    expect((string) new UserId(42))->toBe('42');
});
