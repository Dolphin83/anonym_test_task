<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User\ValueObject;

use MK\UserManagement\Domain\User\Exception\InvalidUserName;
use MK\UserManagement\Domain\User\Exception\UserNameContainsBannedWord;
use MK\UserManagement\Domain\User\Policy\BannedWordsProvider;

final class UserName
{
    private const string PATTERN = '/\A[a-z0-9]{8,}\z/';

    private function __construct(private readonly string $value)
    {
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public static function fromString(string $value, BannedWordsProvider $bannedWordsProvider): self
    {
        if (!preg_match(self::PATTERN, $value)) {
            throw new InvalidUserName('User name must match /^[a-z0-9]{8,}$/');
        }

        foreach (self::extractWords($value) as $word) {
            if ($bannedWordsProvider->isBannedWord($word)) {
                throw new UserNameContainsBannedWord($word);
            }
        }

        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /**
     * Whole-word matching for usernames with a-z0-9 only.
     * We treat any contiguous a-z segment as a "word".
     *
     * @return list<string>
     */
    private static function extractWords(string $value): array
    {
        preg_match_all('/[a-z]+/', $value, $matches);

        return $matches[0];
    }
}
