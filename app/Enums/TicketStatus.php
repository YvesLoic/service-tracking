<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Ouvert = 'ouvert';
    case Assigne = 'assigne';
    case Diagnostic = 'diagnostic';
    case Reparation = 'reparation';
    case Resolu = 'resolu';
    case NonReparable = 'non_reparable';
    case Cloture = 'cloture';

    public function label(): string
    {
        return match ($this) {
            self::Ouvert => 'Ouvert',
            self::Assigne => 'Assigné',
            self::Diagnostic => 'En cours de diagnostic',
            self::Reparation => 'En réparation',
            self::Resolu => 'Résolu',
            self::NonReparable => 'Non réparable',
            self::Cloture => 'Clôturé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Ouvert => 'blue',
            self::Assigne => 'indigo',
            self::Diagnostic => 'yellow',
            self::Reparation => 'orange',
            self::Resolu => 'green',
            self::NonReparable => 'red',
            self::Cloture => 'gray',
        };
    }
}
