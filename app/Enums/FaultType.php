<?php

namespace App\Enums;

enum FaultType: string
{
    case Choc = 'choc';
    case Surtension = 'surtension';
    case DefautFabrication = 'defaut_fabrication';
    case Usure = 'usure';
    case ProblemeLogiciel = 'probleme_logiciel';
    case Autre = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::Choc => 'Choc physique',
            self::Surtension => 'Surtension électrique',
            self::DefautFabrication => 'Défaut de fabrication',
            self::Usure => 'Usure normale',
            self::ProblemeLogiciel => 'Problème logiciel',
            self::Autre => 'Autre',
        };
    }
}
