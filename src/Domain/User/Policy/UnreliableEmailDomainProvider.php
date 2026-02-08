<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User\Policy;

interface UnreliableEmailDomainProvider
{
    public function isUnreliable(string $domain): bool;
}
