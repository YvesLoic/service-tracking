<?php

namespace App\Enums;

enum WarrantyStatus: string
{
    case Active = 'active';
    case Expiree = 'expiree';
    case ReclamationEnCours = 'reclamation_en_cours';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Expiree => 'Expirée',
            self::ReclamationEnCours => 'Réclamation en cours',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Expiree => 'gray',
            self::ReclamationEnCours => 'orange',
        };
    }
}
