<?php

namespace App\Http\Controllers;

use App\Enums\FaultType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\WarrantyStatus;
use App\Models\Client;
use App\Models\Product;
use App\Models\SavTicket;
use App\Models\SlaConfig;
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SavTicketController extends Controller
{
    public function index(Request $request)
    {
        $query = SavTicket::with('client:id,raison_sociale', 'product:id,name,reference', 'assignee:id,name');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhereHas('client', fn ($c) => $c->where('raison_sociale', 'like', "%{$search}%"))
                  ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) $query->where('status', $status);
        if ($priority = $request->input('priority')) $query->where('priority', $priority);

        $tickets = $query->latest('opened_at')->paginate(15)->withQueryString();

        $tickets->getCollection()->transform(function ($t) {
            $t->resolution_time_hours = $t->resolution_time_hours;
            return $t;
        });

        return Inertia::render('SavTickets/Index', [
            'tickets' => $tickets,
            'filters' => $request->only(['search', 'status', 'priority']),
            'statuses' => collect(TicketStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label(), 'color' => $s->color()]),
            'priorities' => collect(TicketPriority::cases())->map(fn ($p) => ['value' => $p->value, 'label' => $p->label(), 'color' => $p->color()]),
        ]);
    }

    public function create()
    {
        return Inertia::render('SavTickets/Create', [
            'clients' => Client::select('id', 'raison_sociale')->orderBy('raison_sociale')->get(),
            'products' => Product::where('is_active', true)->select('id', 'name', 'reference')->get(),
            'technicians' => User::where('role', 'technicien')->orWhere('role', 'admin')->select('id', 'name')->get(),
            'faultTypes' => collect(FaultType::cases())->map(fn ($f) => ['value' => $f->value, 'label' => $f->label()]),
            'priorities' => collect(TicketPriority::cases())->map(fn ($p) => ['value' => $p->value, 'label' => $p->label()]),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'product_id' => ['required', 'exists:products,id'],
            'fault_type' => ['required', Rule::enum(FaultType::class)],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        // Check warranty
        $warranty = Warranty::where('client_id', $request->client_id)
            ->where('product_id', $request->product_id)
            ->where('status', WarrantyStatus::Active)
            ->whereDate('end_date', '>=', now())
            ->first();

        $ticketNumber = 'SAV-' . date('Y') . '-' . str_pad(
            SavTicket::whereYear('created_at', date('Y'))->count() + 1,
            4, '0', STR_PAD_LEFT
        );

        $ticket = SavTicket::create([
            'warranty_id' => $warranty?->id,
            'client_id' => $request->client_id,
            'product_id' => $request->product_id,
            'assigned_to' => $request->assigned_to,
            'created_by' => $request->user()->id,
            'ticket_number' => $ticketNumber,
            'fault_type' => $request->fault_type,
            'description' => $request->description,
            'priority' => $request->priority,
            'status' => $request->assigned_to ? TicketStatus::Assigne : TicketStatus::Ouvert,
            'is_under_warranty' => (bool) $warranty,
            'opened_at' => now(),
            'assigned_at' => $request->assigned_to ? now() : null,
        ]);

        if ($warranty) {
            $warranty->update(['status' => WarrantyStatus::ReclamationEnCours]);
        }

        return redirect()->route('sav-tickets.show', $ticket)
            ->with('success', 'Ticket SAV créé.' . ($warranty ? ' Produit sous garantie.' : ' Produit hors garantie.'));
    }

    public function addComment(Request $request, SavTicket $savTicket)
    {
        $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $savTicket->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->body,
        ]);

        return back()->with('success', 'Commentaire ajouté.');
    }

    public function show(SavTicket $savTicket)
    {
        $savTicket->load([
            'client:id,raison_sociale,email,telephone',
            'product:id,name,reference',
            'assignee:id,name',
            'creator:id,name',
            'warranty',
            'comments.user:id,name',
        ]);

        $savTicket->resolution_time_hours = $savTicket->resolution_time_hours;

        $sla = SlaConfig::where('priority', $savTicket->priority)->first();

        return Inertia::render('SavTickets/Show', [
            'ticket' => $savTicket,
            'sla' => $sla,
            'technicians' => User::where('role', 'technicien')->orWhere('role', 'admin')->select('id', 'name')->get(),
        ]);
    }

    public function assign(Request $request, SavTicket $savTicket)
    {
        $request->validate(['assigned_to' => ['required', 'exists:users,id']]);

        $savTicket->update([
            'assigned_to' => $request->assigned_to,
            'assigned_at' => now(),
            'status' => TicketStatus::Assigne,
        ]);

        return back()->with('success', 'Technicien assigné.');
    }

    public function updateStatus(Request $request, SavTicket $savTicket)
    {
        $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
            'labor_hours' => ['nullable', 'numeric', 'min:0'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'parts_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $data = ['status' => $request->status];

        if ($request->resolution_notes) $data['resolution_notes'] = $request->resolution_notes;

        if (in_array($request->status, [TicketStatus::Resolu->value, TicketStatus::NonReparable->value])) {
            $data['resolved_at'] = now();
            $data['labor_hours'] = $request->labor_hours;
            $data['labor_cost'] = $request->labor_cost;
            $data['parts_cost'] = $request->parts_cost;
            $data['total_cost'] = ($request->labor_cost ?? 0) + ($request->parts_cost ?? 0);
        }

        if ($request->status === TicketStatus::Cloture->value) {
            $data['closed_at'] = now();
            // Restore warranty status if under warranty
            if ($savTicket->warranty_id) {
                $warranty = $savTicket->warranty;
                if ($warranty && $warranty->end_date->isFuture()) {
                    $warranty->update(['status' => WarrantyStatus::Active]);
                } else if ($warranty) {
                    $warranty->update(['status' => WarrantyStatus::Expiree]);
                }
            }
        }

        $savTicket->update($data);

        return back()->with('success', 'Statut mis à jour.');
    }
}
