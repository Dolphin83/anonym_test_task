<?php

declare(strict_types=1);

namespace MK\UserManagement\Infrastructure\Policy;

use MK\UserManagement\Domain\User\Policy\UnreliableEmailDomainProvider;

final readonly class InMemoryUnreliableEmailDomainProvider implements UnreliableEmailDomainProvider
{
    /**
     * @var array<string, true>
     */
    private array $domains;

    /**
     * @param list<string> $domains
     */
    public function __construct(array $domains)
    {
        $map = [];
        foreach ($domains as $domain) {
            $map[strtolower($domain)] = true;
        }

        $this->domains = $map;
    }

    public function isUnreliable(string $domain): bool
    {
        return isset($this->domains[strtolower($domain)]);
    }
}
