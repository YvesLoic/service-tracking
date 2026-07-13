<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CostAnalysisController extends Controller
{
    public function index(Request $request)
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // Per-invoice breakdown
        $invoicesQuery = Invoice::with('client:id,raison_sociale')
            ->whereNotIn('status', ['brouillon', 'annulee']);

        if ($dateFrom) {
            $invoicesQuery->whereDate('issued_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $invoicesQuery->whereDate('issued_at', '<=', $dateTo);
        }

        $invoices = $invoicesQuery
            ->withSum('payments', 'amount')
            ->latest('issued_at')
            ->get()
            ->map(function ($inv) {
                // Calculate cost of goods from invoice items
                $costOfGoods = $inv->items()
                    ->join('products', 'invoice_items.product_id', '=', 'products.id')
                    ->sum(DB::raw('products.purchase_price * invoice_items.quantity'));

                $grossMargin = $inv->total_ht - $costOfGoods;
                $netMargin = $grossMargin - $inv->ir_amount;

                return [
                    'id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'client' => $inv->client->raison_sociale ?? '—',
                    'issued_at' => $inv->issued_at?->format('Y-m-d'),
                    'total_ht' => (float) $inv->total_ht,
                    'total_tva' => (float) $inv->total_tva,
                    'total_ttc' => (float) $inv->total_ttc,
                    'ir_rate' => (float) $inv->ir_rate,
                    'ir_amount' => (float) $inv->ir_amount,
                    'net_amount' => (float) $inv->net_amount,
                    'cost_of_goods' => $costOfGoods,
                    'gross_margin' => $grossMargin,
                    'gross_margin_pct' => $inv->total_ht > 0 ? round($grossMargin / $inv->total_ht * 100, 1) : 0,
                    'net_margin' => $netMargin,
                    'net_margin_pct' => $inv->total_ht > 0 ? round($netMargin / $inv->total_ht * 100, 1) : 0,
                    'total_paid' => (float) ($inv->payments_sum_amount ?? 0),
                ];
            });

        // Consolidated totals
        $consolidated = [
            'total_ht' => $invoices->sum('total_ht'),
            'total_tva' => $invoices->sum('total_tva'),
            'total_ttc' => $invoices->sum('total_ttc'),
            'total_ir' => $invoices->sum('ir_amount'),
            'total_net' => $invoices->sum('net_amount'),
            'total_cost' => $invoices->sum('cost_of_goods'),
            'total_gross_margin' => $invoices->sum('gross_margin'),
            'total_net_margin' => $invoices->sum('net_margin'),
            'total_paid' => $invoices->sum('total_paid'),
            'invoice_count' => $invoices->count(),
        ];

        if ($consolidated['total_ht'] > 0) {
            $consolidated['gross_margin_pct'] = round($consolidated['total_gross_margin'] / $consolidated['total_ht'] * 100, 1);
            $consolidated['net_margin_pct'] = round($consolidated['total_net_margin'] / $consolidated['total_ht'] * 100, 1);
        } else {
            $consolidated['gross_margin_pct'] = 0;
            $consolidated['net_margin_pct'] = 0;
        }

        // Per-category breakdown
        $categoryBreakdown = InvoiceItem::query()
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->leftJoin('products', 'invoice_items.product_id', '=', 'products.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->when($dateFrom, fn ($q) => $q->whereDate('invoices.issued_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoices.issued_at', '<=', $dateTo))
            ->select(
                DB::raw("COALESCE(products.category, 'prestation') as category"),
                DB::raw('SUM(invoice_items.total_price) as revenue'),
                DB::raw('SUM(COALESCE(products.purchase_price, 0) * invoice_items.quantity) as cost'),
            )
            ->groupBy('category')
            ->get()
            ->map(function ($row) {
                $margin = $row->revenue - $row->cost;
                return [
                    'category' => $row->category,
                    'revenue' => (float) $row->revenue,
                    'cost' => (float) $row->cost,
                    'margin' => $margin,
                    'margin_pct' => $row->revenue > 0 ? round($margin / $row->revenue * 100, 1) : 0,
                ];
            });

        return Inertia::render('CostAnalysis/Index', [
            'invoices' => $invoices,
            'consolidated' => $consolidated,
            'categoryBreakdown' => $categoryBreakdown,
            'filters' => $request->only(['date_from', 'date_to']),
        ]);
    }
}
