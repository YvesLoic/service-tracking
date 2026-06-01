<?php

namespace App\Enums;

enum ProductCategory: string
{
    case Materiel = 'materiel';
    case Prestation = 'prestation';
    case Consommable = 'consommable';

    public function label(): string
    {
        return match ($this) {
            self::Materiel => 'Matériel',
            self::Prestation => 'Prestation de service',
            self::Consommable => 'Consommable',
        };
    }
}
