<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CollectionsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected array $data) {}

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return ['N° Facture', 'Client', 'Total TTC', 'Payé', 'Reste dû', 'Échéance', 'Jours retard', 'Relance'];
    }

    public function map($row): array
    {
        return [
            $row['invoice_number'], $row['client'],
            $row['total_ttc'], $row['paid'], $row['remaining'],
            $row['due_at'], $row['days_overdue'],
            $row['needs_reminder'] ? 'Oui' : 'Non',
        ];
    }
}
