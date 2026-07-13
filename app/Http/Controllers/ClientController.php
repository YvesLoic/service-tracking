<?php

namespace App\Http\Controllers;

use App\Enums\ClientType;
use App\Http\Requests\ClientRequest;
use App\Models\Client;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $query = Client::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('raison_sociale', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('telephone', 'like', "%{$search}%")
                  ->orWhere('contact_name', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        $clients = $query
            ->withCount(['purchaseOrders', 'invoices', 'savTickets'])
            ->withSum('invoices', 'total_ttc')
            ->withSum('payments', 'amount')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => $request->only(['search', 'type']),
            'clientTypes' => collect(ClientType::cases())->map(fn ($t) => [
                'value' => $t->value,
                'label' => $t->label(),
            ]),
        ]);
    }

    public function create()
    {
        return Inertia::render('Clients/Create', [
            'clientTypes' => collect(ClientType::cases())->map(fn ($t) => [
                'value' => $t->value,
                'label' => $t->label(),
            ]),
        ]);
    }

    public function store(ClientRequest $request)
    {
        Client::create($request->validated());

        return redirect()->route('clients.index')
            ->with('success', 'Client créé avec succès.');
    }

    public function show(Client $client)
    {
        $client->loadCount(['purchaseOrders', 'invoices', 'savTickets']);

        $totalInvoiced = $client->invoices()->sum('total_ttc');
        $totalPaid = $client->invoices()
            ->join('payments', 'invoices.id', '=', 'payments.invoice_id')
            ->sum('payments.amount');
        $balance = $totalInvoiced - $totalPaid;

        $purchaseOrders = $client->purchaseOrders()
            ->with('creator:id,name')
            ->latest()
            ->limit(10)
            ->get();

        $invoices = $client->invoices()
            ->with('creator:id,name')
            ->latest()
            ->limit(10)
            ->get();

        $payments = $client->invoices()
            ->join('payments', 'invoices.id', '=', 'payments.invoice_id')
            ->join('users', 'payments.recorded_by', '=', 'users.id')
            ->select(
                'payments.*',
                'invoices.invoice_number',
                'users.name as recorded_by_name'
            )
            ->orderByDesc('payments.payment_date')
            ->limit(10)
            ->get();

        return Inertia::render('Clients/Show', [
            'client' => $client,
            'totalInvoiced' => $totalInvoiced,
            'totalPaid' => $totalPaid,
            'balance' => $balance,
            'purchaseOrders' => $purchaseOrders,
            'invoices' => $invoices,
            'payments' => $payments,
        ]);
    }

    public function edit(Client $client)
    {
        return Inertia::render('Clients/Edit', [
            'client' => $client,
            'clientTypes' => collect(ClientType::cases())->map(fn ($t) => [
                'value' => $t->value,
                'label' => $t->label(),
            ]),
        ]);
    }

    public function update(ClientRequest $request, Client $client)
    {
        $client->update($request->validated());

        return redirect()->route('clients.show', $client)
            ->with('success', 'Client mis à jour avec succès.');
    }

    public function destroy(Client $client)
    {
        if ($client->invoices()->exists() || $client->purchaseOrders()->exists()) {
            return back()->with('error', 'Impossible de supprimer ce client car il possède des bons de commande ou factures.');
        }

        $client->delete();

        return redirect()->route('clients.index')
            ->with('success', 'Client supprimé avec succès.');
    }
}
