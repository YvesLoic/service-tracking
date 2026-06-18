<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Virement = 'virement';
    case Cheque = 'cheque';
    case Especes = 'especes';
    case MobileMoney = 'mobile_money';

    public function label(): string
    {
        return match ($this) {
            self::Virement => 'Virement bancaire',
            self::Cheque => 'Chèque',
            self::Especes => 'Espèces',
            self::MobileMoney => 'Mobile Money',
        };
    }
}
