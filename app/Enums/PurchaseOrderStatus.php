<?php

namespace App\Enums;

enum PurchaseOrderStatus: string
{
    case Brouillon = 'brouillon';
    case EnAttente = 'en_attente';
    case Valide = 'valide';
    case PartiellementFacture = 'partiellement_facture';
    case Facture = 'facture';
    case Annule = 'annule';

    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::EnAttente => 'En attente de validation',
            self::Valide => 'Validé',
            self::PartiellementFacture => 'Partiellement facturé',
            self::Facture => 'Entièrement facturé',
            self::Annule => 'Annulé',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Brouillon => 'gray',
            self::EnAttente => 'yellow',
            self::Valide => 'blue',
            self::PartiellementFacture => 'indigo',
            self::Facture => 'green',
            self::Annule => 'red',
        };
    }
}
