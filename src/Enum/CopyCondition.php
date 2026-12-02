<?php

declare(strict_types=1);

namespace App\Enum;

enum CopyCondition: string
{
    case GOOD = 'good';
    case DAMAGED = 'damaged';
    case LOST = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::GOOD => 'Bon',
            self::DAMAGED => 'Abîmé',
            self::LOST => 'Perdu',
        };
    }
}
