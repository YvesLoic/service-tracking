<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SavTicket;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DirectionController extends Controller
{
    /**
     * 4.1 — Tableau comparatif de rentabilité réelle des prestations
     */
    public function profitabilityComparison()
    {
        // Per-product real profitability: CA - costs - IR - SAV costs
        $products = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('products', 'invoice_items.product_id', '=', 'products.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->select(
                'products.id', 'products.name', 'products.reference', 'products.category',
                DB::raw('SUM(invoice_items.quantity) as qty_sold'),
                DB::raw('SUM(invoice_items.total_price) as revenue'),
                DB::raw('SUM(products.purchase_price * invoice_items.quantity) as direct_cost'),
            )
            ->groupBy('products.id', 'products.name', 'products.reference', 'products.category')
            ->get()
            ->map(function ($row) {
                $irAmount = round($row->revenue * 1.1925 * 0.055, 2);

                $savCost = (float) SavTicket::where('product_id', $row->id)
                    ->where('is_under_warranty', true)
                    ->sum('total_cost');

                $realProfit = $row->revenue - $row->direct_cost - $irAmount - $savCost;
                $realPct = $row->revenue > 0 ? round($realProfit / $row->revenue * 100, 1) : 0;

                $savTicketCount = SavTicket::where('product_id', $row->id)->count();
                $faultRate = $row->qty_sold > 0 ? round($savTicketCount / $row->qty_sold * 100, 1) : 0;

                return [
                    'id' => $row->id,
                    'name' => $row->name,
                    'reference' => $row->reference,
                    'category' => $row->category,
                    'qty_sold' => (int) $row->qty_sold,
                    'revenue' => (float) $row->revenue,
                    'direct_cost' => (float) $row->direct_cost,
                    'ir_amount' => $irAmount,
                    'sav_cost' => $savCost,
                    'real_profit' => $realProfit,
                    'real_pct' => $realPct,
                    'sav_ticket_count' => $savTicketCount,
                    'fault_rate' => $faultRate,
                ];
            })
            ->sortByDesc('real_profit')
            ->values();

        // Recommendations
        $topProfitable = $products->where('real_pct', '>=', 20)->take(3)->pluck('name')->toArray();
        $highSav = $products->where('fault_rate', '>', 10)->sortByDesc('fault_rate')->take(3)->pluck('name')->toArray();

        // Client profitability with SAV
        $clients = DB::table('invoices')
            ->join('clients', 'invoices.client_id', '=', 'clients.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->select('clients.id', 'clients.raison_sociale', DB::raw('SUM(invoices.total_ttc) as total_ttc'))
            ->groupBy('clients.id', 'clients.raison_sociale')
            ->get()
            ->map(function ($row) {
                $savCost = (float) SavTicket::where('client_id', $row->id)
                    ->where('is_under_warranty', true)
                    ->sum('total_cost');

                return [
                    'id' => $row->id,
                    'raison_sociale' => $row->raison_sociale,
                    'total_ttc' => (float) $row->total_ttc,
                    'sav_cost' => $savCost,
                    'net' => (float) $row->total_ttc - $savCost,
                ];
            })
            ->sortByDesc('net')
            ->values();

        $topClients = $clients->take(3)->pluck('raison_sociale')->toArray();
        $highSavClients = $clients->where('sav_cost', '>', 0)->sortByDesc('sav_cost')->take(3)->pluck('raison_sociale')->toArray();

        $categoryLabels = ['materiel' => 'Matériel', 'prestation' => 'Prestation', 'consommable' => 'Consommable'];

        return Inertia::render('Direction/Profitability', [
            'products' => $products,
            'clients' => $clients,
            'recommendations' => [
                'topProfitable' => $topProfitable,
                'highSav' => $highSav,
                'topClients' => $topClients,
                'highSavClients' => $highSavClients,
            ],
            'categoryLabels' => $categoryLabels,
        ]);
    }

    /**
     * 4.2 — Rapport de synthèse pour la direction
     */
    public function synthesis()
    {
        $now = Carbon::now();

        // Financial summary
        $caTotal = (float) Invoice::whereNotIn('status', ['brouillon', 'annulee'])->sum('total_ttc');
        $totalHt = (float) Invoice::whereNotIn('status', ['brouillon', 'annulee'])->sum('total_ht');
        $totalIr = (float) Invoice::whereNotIn('status', ['brouillon', 'annulee'])->sum('ir_amount');
        $totalNet = (float) Invoice::whereNotIn('status', ['brouillon', 'annulee'])->sum('net_amount');
        $totalPaid = (float) Payment::sum('amount');

        $totalCost = (float) DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->leftJoin('products', 'invoice_items.product_id', '=', 'products.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->sum(DB::raw('COALESCE(products.purchase_price, 0) * invoice_items.quantity'));

        $totalSavCost = (float) SavTicket::where('is_under_warranty', true)->sum('total_cost');
        $operatingMargin = $totalHt - $totalCost - $totalIr - $totalSavCost;

        $invoiceCount = Invoice::whereNotIn('status', ['brouillon', 'annulee'])->count();
        $recoveryRate = $caTotal > 0 ? round($totalPaid / $caTotal * 100, 1) : 0;

        // SAV summary
        $savTotal = SavTicket::count();
        $savResolved = SavTicket::whereIn('status', ['resolu', 'cloture'])->count();
        $avgResolution = round(SavTicket::whereNotNull('resolved_at')
            ->select(DB::raw('AVG((julianday(resolved_at) - julianday(opened_at)) * 24) as h'))
            ->value('h') ?? 0, 1);

        // Top 5 clients
        $topClients = DB::table('invoices')
            ->join('clients', 'invoices.client_id', '=', 'clients.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->select('clients.raison_sociale', DB::raw('SUM(invoices.total_ttc) as total'))
            ->groupBy('clients.raison_sociale')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // CA trend 12 months
        $caTrend = Trend::model(Invoice::class)
            ->dateColumn('issued_at')
            ->between(start: $now->copy()->subMonths(11)->startOfMonth(), end: $now->copy()->endOfMonth())
            ->perMonth()
            ->sum('total_ttc');

        // CA trend 6 months
        $caTrend6 = Trend::model(Invoice::class)
            ->dateColumn('issued_at')
            ->between(start: $now->copy()->subMonths(5)->startOfMonth(), end: $now->copy()->endOfMonth())
            ->perMonth()
            ->sum('total_ttc');

        // SAV trend 12 months
        $savTrend = Trend::model(SavTicket::class)
            ->dateColumn('opened_at')
            ->between(start: $now->copy()->subMonths(11)->startOfMonth(), end: $now->copy()->endOfMonth())
            ->perMonth()
            ->count();

        return Inertia::render('Direction/Synthesis', [
            'financial' => [
                'caTotal' => $caTotal,
                'totalHt' => $totalHt,
                'totalCost' => $totalCost,
                'totalIr' => $totalIr,
                'totalSavCost' => $totalSavCost,
                'totalNet' => $totalNet,
                'operatingMargin' => $operatingMargin,
                'totalPaid' => $totalPaid,
                'invoiceCount' => $invoiceCount,
                'recoveryRate' => $recoveryRate,
            ],
            'sav' => [
                'total' => $savTotal,
                'resolved' => $savResolved,
                'avgResolution' => $avgResolution,
                'totalCost' => $totalSavCost,
            ],
            'topClients' => $topClients,
            'caTrend' => $caTrend->map(fn (TrendValue $v) => ['date' => $v->date, 'value' => (float) $v->aggregate]),
            'caTrend6' => $caTrend6->map(fn (TrendValue $v) => ['date' => $v->date, 'value' => (float) $v->aggregate]),
            'savTrend' => $savTrend->map(fn (TrendValue $v) => ['date' => $v->date, 'value' => (int) $v->aggregate]),
        ]);
    }
}
