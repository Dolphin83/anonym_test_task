<?php

declare(strict_types=1);

namespace Tests\Support\Policy;

use MK\UserManagement\Domain\User\Policy\UnreliableEmailDomainProvider;

final class StaticUnreliableEmailDomainProvider implements UnreliableEmailDomainProvider
{
    /**
     * @param list<string> $domains
     */
    public function __construct(private array $domains)
    {
    }

    public function isUnreliable(string $domain): bool
    {
        return \in_array(strtolower($domain), array_map('strtolower', $this->domains), true);
    }
}
