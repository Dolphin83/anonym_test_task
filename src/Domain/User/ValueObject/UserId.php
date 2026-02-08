<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User\ValueObject;

use InvalidArgumentException;

final readonly class UserId
{
    public function __construct(private int $value)
    {
        if ($value < 1) {
            throw new InvalidArgumentException('UserId must be a positive integer.');
        }
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }

    public function toInt(): int
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
