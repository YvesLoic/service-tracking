<?php

namespace App\Http\Controllers;

use App\Enums\WarrantyStatus;
use App\Models\Warranty;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WarrantyController extends Controller
{
    public function index(Request $request)
    {
        $query = Warranty::with('product:id,name,reference', 'client:id,raison_sociale');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%"))
                  ->orWhereHas('client', fn ($c) => $c->where('raison_sociale', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Auto-expire
        Warranty::where('status', WarrantyStatus::Active)
            ->whereDate('end_date', '<', now())
            ->update(['status' => WarrantyStatus::Expiree]);

        $warranties = $query
            ->withCount('savTickets')
            ->latest('end_date')
            ->paginate(15)
            ->withQueryString();

        $warranties->getCollection()->transform(function ($w) {
            $w->days_remaining = $w->days_remaining;
            $totalDays = $w->start_date->diffInDays($w->end_date);
            $elapsed = $w->start_date->diffInDays(now());
            $w->progress = $totalDays > 0 ? min(100, round($elapsed / $totalDays * 100)) : 100;
            return $w;
        });

        return Inertia::render('Warranties/Index', [
            'warranties' => $warranties,
            'filters' => $request->only(['search', 'status']),
            'statuses' => collect(WarrantyStatus::cases())->map(fn ($s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'color' => $s->color(),
            ]),
        ]);
    }

    public function show(Warranty $warranty)
    {
        $warranty->load([
            'product:id,name,reference,category',
            'client:id,raison_sociale,email,telephone',
            'invoiceItem.invoice:id,invoice_number,issued_at',
            'savTickets' => fn ($q) => $q->with('assignee:id,name')->latest('opened_at'),
        ]);

        $warranty->days_remaining = $warranty->days_remaining;
        $totalDays = $warranty->start_date->diffInDays($warranty->end_date);
        $elapsed = $warranty->start_date->diffInDays(now());
        $warranty->progress = $totalDays > 0 ? min(100, round($elapsed / $totalDays * 100)) : 100;

        // History: how many warranties this product has had
        $productWarrantyCount = Warranty::where('product_id', $warranty->product_id)->count();

        return Inertia::render('Warranties/Show', [
            'warranty' => $warranty,
            'productWarrantyCount' => $productWarrantyCount,
        ]);
    }
}
