<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ProfitabilityExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected array $data) {}

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return ['Produit', 'Référence', 'Catégorie', 'Qté vendue', 'CA HT', 'Coût achat', 'Marge brute', 'Marge brute %', 'IR prélevé', 'Marge nette', 'Marge nette %'];
    }

    public function map($row): array
    {
        return [
            $row['name'], $row['reference'], $row['category'],
            $row['qty_sold'], $row['revenue'], $row['cost'],
            $row['gross_margin'], $row['gross_pct'] . '%',
            $row['ir_amount'], $row['net_margin'], $row['net_pct'] . '%',
        ];
    }
}
