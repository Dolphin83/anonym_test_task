<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User\Policy;

interface BannedWordsProvider
{
    public function isBannedWord(string $word): bool;
}
