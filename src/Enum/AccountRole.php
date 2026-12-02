<?php

declare(strict_types=1);

namespace App\Enum;

enum AccountRole: string
{
    case MEMBER = 'ROLE_MEMBER';
    case LIBRARIAN = 'ROLE_LIBRARIAN';
    case ADMIN = 'ROLE_ADMIN';
}
