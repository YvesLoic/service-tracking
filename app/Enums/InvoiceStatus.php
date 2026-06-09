<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Brouillon = 'brouillon';
    case Emise = 'emise';
    case PartiellementPayee = 'partiellement_payee';
    case Payee = 'payee';
    case EnRetard = 'en_retard';
    case Annulee = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Emise => 'Émise',
            self::PartiellementPayee => 'Partiellement payée',
            self::Payee => 'Payée',
            self::EnRetard => 'En retard',
            self::Annulee => 'Annulée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Brouillon => 'gray',
            self::Emise => 'blue',
            self::PartiellementPayee => 'yellow',
            self::Payee => 'green',
            self::EnRetard => 'red',
            self::Annulee => 'red',
        };
    }
}
