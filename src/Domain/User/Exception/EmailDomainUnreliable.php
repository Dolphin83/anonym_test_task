<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User\Exception;

use DomainException;

final class EmailDomainUnreliable extends DomainException
{
    public function __construct(public readonly string $domain)
    {
        parent::__construct("Email domain is unreliable: {$domain}");
    }
}
