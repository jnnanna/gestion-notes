<?php

namespace App\Enums;

enum TypeSession: string
{
    case NORMALE = 'normale';
    case RATTRAPAGE = 'rattrapage';
    case SPECIALE = 'speciale';

    public function label(): string
    {
        return match($this) {
            self::NORMALE => 'Session Normale',
            self::RATTRAPAGE => 'Session de Rattrapage',
            self::SPECIALE => 'Session Spéciale',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::NORMALE => 'primary',
            self::RATTRAPAGE => 'warning',
            self::SPECIALE => 'info',
        };
    }
}
