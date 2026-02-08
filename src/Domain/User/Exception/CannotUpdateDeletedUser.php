<?php

declare(strict_types=1);

namespace MK\UserManagement\Domain\User\Exception;

use DomainException;

final class CannotUpdateDeletedUser extends DomainException
{
}
