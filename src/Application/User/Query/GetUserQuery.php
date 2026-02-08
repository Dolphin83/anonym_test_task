<?php

declare(strict_types=1);

namespace MK\UserManagement\Application\User\Query;

final readonly class GetUserQuery
{
    public function __construct(public int $id)
    {
    }
}
