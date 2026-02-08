<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User\Exception;

use DomainException;

final class UserNameContainsBannedWord extends DomainException
{
    public function __construct(public readonly string $word)
    {
        parent::__construct("User name contains banned word: {$word}");
    }
}
