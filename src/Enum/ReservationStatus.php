<?php

declare(strict_types=1);

namespace App\Enum;

enum ReservationStatus: string
{
    case PENDING = 'pending';
    case READY = 'ready';
    case FULFILLED = 'fulfilled';
    case CANCELLED = 'cancelled';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::READY => 'À retirer',
            self::FULFILLED => 'Terminée',
            self::CANCELLED => 'Annulée',
            self::EXPIRED => 'Expirée',
        };
    }
}
