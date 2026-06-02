<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseOrderStatus;
use App\Mail\PurchaseOrderMail;
use App\Models\Client;
use App\Models\Product;
use App\Models\PurchaseOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseOrder::with('client:id,raison_sociale', 'creator:id,name');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhereHas('client', fn ($c) => $c->where('raison_sociale', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $purchaseOrders = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('PurchaseOrders/Index', [
            'purchaseOrders' => $purchaseOrders,
            'filters' => $request->only(['search', 'status']),
            'statuses' => collect(PurchaseOrderStatus::cases())->map(fn ($s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'color' => $s->color(),
            ]),
        ]);
    }

    public function create()
    {
        return Inertia::render('PurchaseOrders/Create', [
            'clients' => Client::select('id', 'raison_sociale')->orderBy('raison_sociale')->get(),
            'products' => Product::where('is_active', true)->select('id', 'name', 'reference', 'selling_price', 'category')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.designation' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $purchaseOrder = DB::transaction(function () use ($request) {
            $totalHt = collect($request->items)->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
            $totalTva = round($totalHt * 0.1925, 2);
            $totalTtc = $totalHt + $totalTva;

            $reference = 'BC-' . date('Y') . '-' . str_pad(
                PurchaseOrder::whereYear('created_at', date('Y'))->count() + 1,
                4, '0', STR_PAD_LEFT
            );

            $po = PurchaseOrder::create([
                'client_id' => $request->client_id,
                'created_by' => $request->user()->id,
                'reference' => $reference,
                'status' => PurchaseOrderStatus::Brouillon,
                'total_ht' => $totalHt,
                'total_tva' => $totalTva,
                'total_ttc' => $totalTtc,
                'notes' => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $po->items()->create([
                    'product_id' => $item['product_id'],
                    'designation' => $item['designation'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ]);
            }

            return $po;
        });

        return redirect()->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Bon de commande créé avec succès.');
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load([
            'client:id,raison_sociale,email,telephone',
            'creator:id,name',
            'validator:id,name',
            'items.product:id,name,reference',
            'invoices:id,purchase_order_id,invoice_number,status,total_ttc',
        ]);

        return Inertia::render('PurchaseOrders/Show', [
            'purchaseOrder' => $purchaseOrder,
        ]);
    }

    public function edit(PurchaseOrder $purchaseOrder)
    {
        if (!in_array($purchaseOrder->status, [PurchaseOrderStatus::Brouillon, PurchaseOrderStatus::EnAttente])) {
            return back()->with('error', 'Seuls les bons de commande en brouillon ou en attente peuvent être modifiés.');
        }

        $purchaseOrder->load('items');

        return Inertia::render('PurchaseOrders/Edit', [
            'purchaseOrder' => $purchaseOrder,
            'clients' => Client::select('id', 'raison_sociale')->orderBy('raison_sociale')->get(),
            'products' => Product::where('is_active', true)->select('id', 'name', 'reference', 'selling_price', 'category')->get(),
        ]);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        if (!in_array($purchaseOrder->status, [PurchaseOrderStatus::Brouillon, PurchaseOrderStatus::EnAttente])) {
            return back()->with('error', 'Ce bon de commande ne peut plus être modifié.');
        }

        $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.designation' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($request, $purchaseOrder) {
            $totalHt = collect($request->items)->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
            $totalTva = round($totalHt * 0.1925, 2);
            $totalTtc = $totalHt + $totalTva;

            $purchaseOrder->update([
                'client_id' => $request->client_id,
                'total_ht' => $totalHt,
                'total_tva' => $totalTva,
                'total_ttc' => $totalTtc,
                'notes' => $request->notes,
            ]);

            $purchaseOrder->items()->delete();
            foreach ($request->items as $item) {
                $purchaseOrder->items()->create([
                    'product_id' => $item['product_id'],
                    'designation' => $item['designation'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ]);
            }
        });

        return redirect()->route('purchase-orders.show', $purchaseOrder)
            ->with('success', 'Bon de commande mis à jour.');
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== PurchaseOrderStatus::Brouillon) {
            return back()->with('error', 'Seuls les bons de commande en brouillon peuvent être supprimés.');
        }

        $purchaseOrder->items()->delete();
        $purchaseOrder->delete();

        return redirect()->route('purchase-orders.index')
            ->with('success', 'Bon de commande supprimé.');
    }

    public function submit(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== PurchaseOrderStatus::Brouillon) {
            return back()->with('error', 'Ce bon de commande ne peut pas être soumis.');
        }

        $purchaseOrder->update(['status' => PurchaseOrderStatus::EnAttente]);

        return back()->with('success', 'Bon de commande soumis pour validation.');
    }

    public function validate(PurchaseOrder $purchaseOrder, Request $request)
    {
        if ($purchaseOrder->status !== PurchaseOrderStatus::EnAttente) {
            return back()->with('error', 'Ce bon de commande ne peut pas être validé.');
        }

        $purchaseOrder->update([
            'status' => PurchaseOrderStatus::Valide,
            'validated_at' => now(),
            'validated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Bon de commande validé.');
    }

    public function cancel(PurchaseOrder $purchaseOrder)
    {
        if (in_array($purchaseOrder->status, [PurchaseOrderStatus::Facture, PurchaseOrderStatus::Annule])) {
            return back()->with('error', 'Ce bon de commande ne peut pas être annulé.');
        }

        $purchaseOrder->update(['status' => PurchaseOrderStatus::Annule]);

        return back()->with('success', 'Bon de commande annulé.');
    }

    public function pdf(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load([
            'client:id,raison_sociale,adresse,ville,email,telephone',
            'items.product:id,name,reference',
            'validator:id,name',
        ]);

        $pdf = Pdf::loadView('pdf.purchase-order', compact('purchaseOrder'));

        return $pdf->download("{$purchaseOrder->reference}.pdf");
    }

    public function sendEmail(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load('client');

        if (!$purchaseOrder->client->email) {
            return back()->with('error', 'Ce client n\'a pas d\'adresse email.');
        }

        Mail::to($purchaseOrder->client->email)->queue(new PurchaseOrderMail($purchaseOrder));

        return back()->with('success', "Bon de commande envoyé par email à {$purchaseOrder->client->email}.");
    }
}
