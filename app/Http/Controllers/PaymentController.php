<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with([
            'invoice:id,invoice_number,client_id,total_ttc,status',
            'invoice.client:id,raison_sociale',
            'recorder:id,name',
        ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhereHas('invoice', fn ($i) => $i->where('invoice_number', 'like', "%{$search}%"))
                  ->orWhereHas('invoice.client', fn ($c) => $c->where('raison_sociale', 'like', "%{$search}%"));
            });
        }

        if ($method = $request->input('method')) {
            $query->where('method', $method);
        }

        $payments = $query
            ->latest('payment_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Payments/Index', [
            'payments' => $payments,
            'filters' => $request->only(['search', 'method']),
            'methods' => collect(PaymentMethod::cases())->map(fn ($m) => [
                'value' => $m->value,
                'label' => $m->label(),
            ]),
        ]);
    }

    public function create(Request $request)
    {
        $invoiceId = $request->input('invoice_id');
        $invoice = $invoiceId ? Invoice::with('client:id,raison_sociale')->withSum('payments', 'amount')->find($invoiceId) : null;

        $unpaidInvoices = Invoice::whereIn('status', [
                InvoiceStatus::Emise,
                InvoiceStatus::PartiellementPayee,
                InvoiceStatus::EnRetard,
            ])
            ->with('client:id,raison_sociale')
            ->withSum('payments', 'amount')
            ->select('id', 'invoice_number', 'client_id', 'total_ttc', 'status')
            ->get()
            ->map(function ($inv) {
                $inv->remaining = $inv->total_ttc - ($inv->payments_sum_amount ?? 0);
                return $inv;
            });

        return Inertia::render('Payments/Create', [
            'invoice' => $invoice,
            'unpaidInvoices' => $unpaidInvoices,
            'methods' => collect(PaymentMethod::cases())->map(fn ($m) => [
                'value' => $m->value,
                'label' => $m->label(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'invoice_id' => ['required', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request) {
            $invoice = Invoice::withSum('payments', 'amount')->findOrFail($request->invoice_id);
            $remaining = $invoice->total_ttc - ($invoice->payments_sum_amount ?? 0);

            if ($request->amount > $remaining) {
                abort(422, 'Le montant dépasse le solde restant dû.');
            }

            Payment::create([
                'invoice_id' => $request->invoice_id,
                'recorded_by' => $request->user()->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'method' => $request->method,
                'reference' => $request->reference,
                'notes' => $request->notes,
            ]);

            // Update invoice status
            $newTotalPaid = ($invoice->payments_sum_amount ?? 0) + $request->amount;

            if ($newTotalPaid >= $invoice->total_ttc) {
                $invoice->update([
                    'status' => InvoiceStatus::Payee,
                    'paid_at' => $request->payment_date,
                ]);
            } else {
                $invoice->update([
                    'status' => InvoiceStatus::PartiellementPayee,
                ]);
            }
        });

        return redirect()->route('payments.index')
            ->with('success', 'Paiement enregistré avec succès.');
    }

    public function destroy(Payment $payment)
    {
        DB::transaction(function () use ($payment) {
            $invoice = $payment->invoice;
            $payment->delete();

            // Recalculate invoice status
            $totalPaid = $invoice->payments()->sum('amount');

            if ($totalPaid <= 0) {
                $invoice->update([
                    'status' => InvoiceStatus::Emise,
                    'paid_at' => null,
                ]);
            } elseif ($totalPaid < $invoice->total_ttc) {
                $invoice->update([
                    'status' => InvoiceStatus::PartiellementPayee,
                    'paid_at' => null,
                ]);
            }
        });

        return redirect()->route('payments.index')
            ->with('success', 'Paiement supprimé.');
    }
}
