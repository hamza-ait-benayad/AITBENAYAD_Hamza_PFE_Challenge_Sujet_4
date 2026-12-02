<?php

declare(strict_types=1);

namespace App\Enum;

enum AccountRole: string
{
    case MEMBER = 'ROLE_MEMBER';
    case LIBRARIAN = 'ROLE_LIBRARIAN';
    case ADMIN = 'ROLE_ADMIN';

    public function label(): string
    {
        return match ($this) {
            self::MEMBER => 'Adhérent',
            self::LIBRARIAN => 'Bibliothécaire',
            self::ADMIN => 'Administrateur',
        };
    }
}
