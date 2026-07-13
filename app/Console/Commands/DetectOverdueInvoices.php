<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Console\Command;

class DetectOverdueInvoices extends Command
{
    protected $signature = 'invoices:detect-overdue';
    protected $description = 'Marque les factures dont la date d\'échéance est dépassée comme en retard';

    public function handle(): int
    {
        $count = Invoice::whereIn('status', [InvoiceStatus::Emise, InvoiceStatus::PartiellementPayee])
            ->whereDate('due_at', '<', now())
            ->update(['status' => InvoiceStatus::EnRetard]);

        $this->info("{$count} facture(s) marquée(s) en retard.");

        return self::SUCCESS;
    }
}
