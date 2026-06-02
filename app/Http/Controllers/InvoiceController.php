<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\PurchaseOrderStatus;
use App\Mail\InvoiceMail;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::with('client:id,raison_sociale', 'creator:id,name');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('client', fn ($c) => $c->where('raison_sociale', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $invoices = $query
            ->withSum('payments', 'amount')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
            'filters' => $request->only(['search', 'status']),
            'statuses' => collect(InvoiceStatus::cases())->map(fn ($s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'color' => $s->color(),
            ]),
        ]);
    }

    public function create(Request $request)
    {
        $purchaseOrder = null;
        if ($poId = $request->input('purchase_order_id')) {
            $purchaseOrder = PurchaseOrder::with('items.product:id,name,reference', 'client:id,raison_sociale')
                ->findOrFail($poId);
        }

        return Inertia::render('Invoices/Create', [
            'purchaseOrder' => $purchaseOrder,
            'clients' => Client::select('id', 'raison_sociale')->orderBy('raison_sociale')->get(),
            'products' => Product::where('is_active', true)->select('id', 'name', 'reference', 'selling_price')->get(),
            'validatedPOs' => PurchaseOrder::where('status', PurchaseOrderStatus::Valide)
                ->with('client:id,raison_sociale')
                ->select('id', 'reference', 'client_id', 'total_ht', 'total_tva', 'total_ttc')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'issued_at' => ['required', 'date'],
            'due_at' => ['required', 'date', 'after_or_equal:issued_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.designation' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $invoice = DB::transaction(function () use ($request) {
            $totalHt = collect($request->items)->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
            $totalTva = round($totalHt * 0.1925, 2);
            $totalTtc = $totalHt + $totalTva;
            $irRate = 5.50;
            $irAmount = round($totalTtc * $irRate / 100, 2);
            $netAmount = $totalTtc - $irAmount;

            $invoiceNumber = 'FAC-' . date('Y') . '-' . str_pad(
                Invoice::whereYear('created_at', date('Y'))->count() + 1,
                4, '0', STR_PAD_LEFT
            );

            $inv = Invoice::create([
                'purchase_order_id' => $request->purchase_order_id,
                'client_id' => $request->client_id,
                'created_by' => $request->user()->id,
                'invoice_number' => $invoiceNumber,
                'status' => InvoiceStatus::Brouillon,
                'total_ht' => $totalHt,
                'total_tva' => $totalTva,
                'total_ttc' => $totalTtc,
                'ir_rate' => $irRate,
                'ir_amount' => $irAmount,
                'net_amount' => $netAmount,
                'issued_at' => $request->issued_at,
                'due_at' => $request->due_at,
                'notes' => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $inv->items()->create([
                    'product_id' => $item['product_id'] ?: null,
                    'designation' => $item['designation'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ]);
            }

            // Update PO status if linked
            if ($request->purchase_order_id) {
                $po = PurchaseOrder::find($request->purchase_order_id);
                if ($po) {
                    $totalInvoiced = Invoice::where('purchase_order_id', $po->id)
                        ->where('status', '!=', InvoiceStatus::Annulee)
                        ->sum('total_ttc');
                    $po->update([
                        'status' => $totalInvoiced >= $po->total_ttc
                            ? PurchaseOrderStatus::Facture
                            : PurchaseOrderStatus::PartiellementFacture,
                    ]);
                }
            }

            return $inv;
        });

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Facture créée avec succès.');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load([
            'client:id,raison_sociale,adresse,ville,email,telephone',
            'creator:id,name',
            'purchaseOrder:id,reference',
            'items.product:id,name,reference',
            'payments.recorder:id,name',
        ]);

        $invoice->total_paid = $invoice->total_paid;
        $invoice->remaining = $invoice->remaining;

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice,
        ]);
    }

    public function destroy(Invoice $invoice)
    {
        if ($invoice->status !== InvoiceStatus::Brouillon) {
            return back()->with('error', 'Seules les factures en brouillon peuvent être supprimées.');
        }

        $invoice->items()->delete();
        $invoice->delete();

        return redirect()->route('invoices.index')
            ->with('success', 'Facture supprimée.');
    }

    public function emit(Invoice $invoice)
    {
        if ($invoice->status !== InvoiceStatus::Brouillon) {
            return back()->with('error', 'Cette facture ne peut pas être émise.');
        }

        $invoice->update(['status' => InvoiceStatus::Emise]);

        return back()->with('success', 'Facture émise.');
    }

    public function cancel(Invoice $invoice)
    {
        if (in_array($invoice->status, [InvoiceStatus::Payee, InvoiceStatus::Annulee])) {
            return back()->with('error', 'Cette facture ne peut pas être annulée.');
        }

        $invoice->update(['status' => InvoiceStatus::Annulee]);

        return back()->with('success', 'Facture annulée.');
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load([
            'client:id,raison_sociale,adresse,ville,email,telephone',
            'items.product:id,name,reference',
            'creator:id,name',
        ]);

        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'));

        return $pdf->download("{$invoice->invoice_number}.pdf");
    }

    public function sendEmail(Invoice $invoice)
    {
        $invoice->load('client');

        if (!$invoice->client->email) {
            return back()->with('error', 'Ce client n\'a pas d\'adresse email.');
        }

        Mail::to($invoice->client->email)->queue(new InvoiceMail($invoice));

        return back()->with('success', "Facture envoyée par email à {$invoice->client->email}.");
    }
}
