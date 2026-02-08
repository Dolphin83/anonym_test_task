<?php

declare(strict_types=1);

namespace MK\UserManagement\Infrastructure\Policy;

use MK\UserManagement\Domain\User\Policy\BannedWordsProvider;

final readonly class InMemoryBannedWordsProvider implements BannedWordsProvider
{
    /**
     * @var array<string, true>
     */
    private array $words;

    /**
     * @param list<string> $words
     */
    public function __construct(array $words)
    {
        $map = [];
        foreach ($words as $word) {
            $map[strtolower($word)] = true;
        }

        $this->words = $map;
    }

    public function isBannedWord(string $word): bool
    {
        return isset($this->words[strtolower($word)]);
    }
}
