<?php

namespace App\Enums;

enum ClientType: string
{
    case GrandCompte = 'grand_compte';
    case Standard = 'standard';

    public function label(): string
    {
        return match ($this) {
            self::GrandCompte => 'Grand Compte',
            self::Standard => 'Standard',
        };
    }
}
