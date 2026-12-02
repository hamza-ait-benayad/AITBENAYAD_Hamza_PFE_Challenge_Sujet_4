<?php

declare(strict_types=1);

namespace App\Enum;

enum ContributionRole: string
{
    case AUTHOR = 'author';
    case TRANSLATOR = 'translator';
    case ILLUSTRATOR = 'illustrator';
    case DIRECTOR = 'director';

    public function label(): string
    {
        return match ($this) {
            self::AUTHOR => 'Auteur',
            self::TRANSLATOR => 'Traducteur',
            self::ILLUSTRATOR => 'Illustrateur',
            self::DIRECTOR => 'Réalisateur',
        };
    }
}
