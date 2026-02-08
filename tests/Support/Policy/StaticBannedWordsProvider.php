<?php

declare(strict_types=1);

namespace Tests\Support\Policy;

use MK\UserManagement\Domain\User\Policy\BannedWordsProvider;

final class StaticBannedWordsProvider implements BannedWordsProvider
{
    /**
     * @param list<string> $words
     */
    public function __construct(private array $words)
    {
    }

    public function isBannedWord(string $word): bool
    {
        return \in_array(strtolower($word), array_map('strtolower', $this->words), true);
    }
}
