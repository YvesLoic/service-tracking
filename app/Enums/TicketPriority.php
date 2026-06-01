<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Basse = 'basse';
    case Moyenne = 'moyenne';
    case Haute = 'haute';
    case Critique = 'critique';

    public function label(): string
    {
        return match ($this) {
            self::Basse => 'Basse',
            self::Moyenne => 'Moyenne',
            self::Haute => 'Haute',
            self::Critique => 'Critique',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Basse => 'gray',
            self::Moyenne => 'blue',
            self::Haute => 'orange',
            self::Critique => 'red',
        };
    }
}
