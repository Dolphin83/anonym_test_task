<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User\ValueObject;

use const FILTER_VALIDATE_EMAIL;

use MK\UserManagement\Domain\User\Exception\EmailDomainUnreliable;
use MK\UserManagement\Domain\User\Exception\InvalidEmailAddress;
use MK\UserManagement\Domain\User\Policy\UnreliableEmailDomainProvider;

final readonly class EmailAddress
{
    private string $normalized;

    private function __construct(private string $value)
    {
        $this->normalized = self::normalize($value);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public static function fromString(string $value, UnreliableEmailDomainProvider $unreliableDomains): self
    {
        $trimmed = trim($value);

        if (filter_var($trimmed, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidEmailAddress('Invalid email address format.');
        }

        $email = new self($trimmed);
        $domain = $email->domain();

        if ($unreliableDomains->isUnreliable($domain)) {
            throw new EmailDomainUnreliable($domain);
        }

        return $email;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function normalized(): string
    {
        return $this->normalized;
    }

    public function domain(): string
    {
        $pos = strrpos($this->normalized, '@');

        return $pos === false ? '' : substr($this->normalized, $pos + 1);
    }

    public function equals(self $other): bool
    {
        return $this->normalized === $other->normalized;
    }

    private static function normalize(string $email): string
    {
        return strtolower(trim($email));
    }
}
