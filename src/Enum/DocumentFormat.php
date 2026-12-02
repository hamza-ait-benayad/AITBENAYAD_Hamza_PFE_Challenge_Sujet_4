<?php

declare(strict_types=1);

namespace App\Enum;

enum DocumentFormat: string
{
    case BOOK = 'book';
    case COMIC = 'comic';
    case DVD = 'dvd';

    public function label(): string
    {
        return match ($this) {
            self::BOOK => 'Livre',
            self::COMIC => 'BD',
            self::DVD => 'DVD',
        };
    }
}
