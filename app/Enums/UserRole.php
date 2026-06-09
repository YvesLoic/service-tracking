<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Gestionnaire = 'gestionnaire';
    case Technicien = 'technicien';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Gestionnaire => 'Gestionnaire',
            self::Technicien => 'Technicien SAV',
        };
    }
}
