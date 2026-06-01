<?php

namespace App\Http\Controllers;

use App\Exports\CollectionsExport;
use App\Exports\ProfitabilityExport;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    /**
     * 2.2 — Reporting rentabilité par produit
     */
    public function profitability(Request $request)
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $clientId = $request->input('client_id');
        $category = $request->input('category');

        $query = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('products', 'invoice_items.product_id', '=', 'products.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->when($dateFrom, fn ($q) => $q->whereDate('invoices.issued_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoices.issued_at', '<=', $dateTo))
            ->when($clientId, fn ($q) => $q->where('invoices.client_id', $clientId))
            ->when($category, fn ($q) => $q->where('products.category', $category))
            ->select(
                'products.id',
                'products.name',
                'products.reference',
                'products.category',
                DB::raw('SUM(invoice_items.quantity) as qty_sold'),
                DB::raw('SUM(invoice_items.total_price) as revenue'),
                DB::raw('SUM(products.purchase_price * invoice_items.quantity) as cost'),
            )
            ->groupBy('products.id', 'products.name', 'products.reference', 'products.category');

        $products = $query->get()->map(function ($row) {
            $grossMargin = $row->revenue - $row->cost;
            $grossPct = $row->revenue > 0 ? round($grossMargin / $row->revenue * 100, 1) : 0;
            // IR is 5.5% of TTC (revenue * 1.1925 * 0.055)
            $irAmount = round($row->revenue * 1.1925 * 0.055, 2);
            $netMargin = $grossMargin - $irAmount;
            $netPct = $row->revenue > 0 ? round($netMargin / $row->revenue * 100, 1) : 0;

            return [
                'id' => $row->id,
                'name' => $row->name,
                'reference' => $row->reference,
                'category' => $row->category,
                'qty_sold' => (int) $row->qty_sold,
                'revenue' => (float) $row->revenue,
                'cost' => (float) $row->cost,
                'gross_margin' => $grossMargin,
                'gross_pct' => $grossPct,
                'ir_amount' => $irAmount,
                'net_margin' => $netMargin,
                'net_pct' => $netPct,
            ];
        })->sortByDesc('net_margin')->values();

        $categoryLabels = ['materiel' => 'Matériel', 'prestation' => 'Prestation', 'consommable' => 'Consommable'];

        return Inertia::render('Reports/Profitability', [
            'products' => $products,
            'filters' => $request->only(['date_from', 'date_to', 'client_id', 'category']),
            'clients' => Client::select('id', 'raison_sociale')->orderBy('raison_sociale')->get(),
            'categories' => collect($categoryLabels)->map(fn ($label, $value) => compact('value', 'label')),
        ]);
    }

    /**
     * 2.3 — Reporting financier périodique
     */
    public function financial(Request $request)
    {
        $now = Carbon::now();
        $year = (int) ($request->input('year') ?: $now->year);
        $month = (int) ($request->input('month') ?: $now->month);

        $startCurrent = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endCurrent = $startCurrent->copy()->endOfMonth();
        $startPrev = $startCurrent->copy()->subYear();
        $endPrev = $startPrev->copy()->endOfMonth();

        // Monthly report
        $monthly = $this->periodStats($startCurrent, $endCurrent);
        $monthlyPrev = $this->periodStats($startPrev, $endPrev);

        // N vs N-1 trend (12 months)
        $startTrendCurrent = Carbon::createFromDate($year, 1, 1);
        $endTrendCurrent = Carbon::createFromDate($year, 12, 31);
        $startTrendPrev = Carbon::createFromDate($year - 1, 1, 1);
        $endTrendPrev = Carbon::createFromDate($year - 1, 12, 31);

        $trendCurrent = Trend::model(Invoice::class)
            ->dateColumn('issued_at')
            ->between(start: $startTrendCurrent, end: $endTrendCurrent)
            ->perMonth()
            ->sum('total_ttc');

        $trendPrev = Trend::model(Invoice::class)
            ->dateColumn('issued_at')
            ->between(start: $startTrendPrev, end: $endTrendPrev)
            ->perMonth()
            ->sum('total_ttc');

        // Client profitability
        $clientProfitability = DB::table('invoices')
            ->join('clients', 'invoices.client_id', '=', 'clients.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->whereBetween('invoices.issued_at', [$startCurrent->copy()->startOfYear(), $endCurrent])
            ->select(
                'clients.id', 'clients.raison_sociale',
                DB::raw('COUNT(invoices.id) as invoice_count'),
                DB::raw('SUM(invoices.total_ht) as total_ht'),
                DB::raw('SUM(invoices.total_ttc) as total_ttc'),
                DB::raw('SUM(invoices.ir_amount) as total_ir'),
                DB::raw('SUM(invoices.net_amount) as total_net'),
            )
            ->groupBy('clients.id', 'clients.raison_sociale')
            ->orderByDesc('total_net')
            ->get()
            ->map(function ($row) {
                $cost = DB::table('invoice_items')
                    ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
                    ->leftJoin('products', 'invoice_items.product_id', '=', 'products.id')
                    ->where('invoices.client_id', $row->id)
                    ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
                    ->sum(DB::raw('COALESCE(products.purchase_price, 0) * invoice_items.quantity'));

                $savCost = DB::table('sav_tickets')
                    ->where('client_id', $row->id)
                    ->where('is_under_warranty', true)
                    ->sum('total_cost');

                $netProfit = $row->total_ht - $cost - $row->total_ir - $savCost;

                return [
                    'id' => $row->id,
                    'raison_sociale' => $row->raison_sociale,
                    'invoice_count' => $row->invoice_count,
                    'total_ht' => (float) $row->total_ht,
                    'total_ttc' => (float) $row->total_ttc,
                    'total_ir' => (float) $row->total_ir,
                    'cost' => (float) $cost,
                    'sav_cost' => (float) $savCost,
                    'net_profit' => $netProfit,
                    'net_pct' => $row->total_ht > 0 ? round($netProfit / $row->total_ht * 100, 1) : 0,
                ];
            })->sortByDesc('net_profit')->values();

        return Inertia::render('Reports/Financial', [
            'monthly' => $monthly,
            'monthlyPrev' => $monthlyPrev,
            'trendCurrent' => $trendCurrent->map(fn (TrendValue $v) => ['date' => $v->date, 'value' => (float) $v->aggregate]),
            'trendPrev' => $trendPrev->map(fn (TrendValue $v) => ['date' => $v->date, 'value' => (float) $v->aggregate]),
            'clientProfitability' => $clientProfitability,
            'year' => $year,
            'month' => $month,
            'filters' => $request->only(['year', 'month']),
        ]);
    }

    /**
     * 2.4 — Suivi des encaissements
     */
    public function collections(Request $request)
    {
        $now = Carbon::now();

        // Unpaid invoices
        $unpaid = Invoice::with('client:id,raison_sociale')
            ->whereIn('status', ['emise', 'partiellement_payee', 'en_retard'])
            ->withSum('payments', 'amount')
            ->latest('due_at')
            ->get()
            ->map(function ($inv) use ($now) {
                $remaining = $inv->total_ttc - ($inv->payments_sum_amount ?? 0);
                $daysOverdue = $inv->due_at ? $now->diffInDays($inv->due_at, false) : 0;
                return [
                    'id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'client' => $inv->client->raison_sociale ?? '—',
                    'client_id' => $inv->client_id,
                    'total_ttc' => (float) $inv->total_ttc,
                    'paid' => (float) ($inv->payments_sum_amount ?? 0),
                    'remaining' => $remaining,
                    'due_at' => $inv->due_at?->format('Y-m-d'),
                    'days_overdue' => max(0, -$daysOverdue),
                    'needs_reminder' => $daysOverdue < -30,
                ];
            });

        // Average payment delay by client
        $avgDelays = DB::table('payments')
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->join('clients', 'invoices.client_id', '=', 'clients.id')
            ->whereNotNull('invoices.issued_at')
            ->select(
                'clients.id', 'clients.raison_sociale',
                DB::raw('AVG(julianday(payments.payment_date) - julianday(invoices.issued_at)) as avg_delay'),
                DB::raw('COUNT(payments.id) as payment_count'),
            )
            ->groupBy('clients.id', 'clients.raison_sociale')
            ->orderByDesc('avg_delay')
            ->get();

        // Payment rate
        $totalInvoiced = Invoice::whereNotIn('status', ['brouillon', 'annulee'])->sum('total_ttc');
        $totalPaid = Payment::sum('amount');
        $recoveryRate = $totalInvoiced > 0 ? round($totalPaid / $totalInvoiced * 100, 1) : 0;

        // On-time vs late
        $paidOnTime = DB::table('payments')
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->whereNotNull('invoices.due_at')
            ->where('payments.payment_date', '<=', DB::raw('invoices.due_at'))
            ->count();
        $paidLate = DB::table('payments')
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->whereNotNull('invoices.due_at')
            ->where('payments.payment_date', '>', DB::raw('invoices.due_at'))
            ->count();

        // Cash flow trend (12 months)
        $cashFlow = Trend::model(Payment::class)
            ->dateColumn('payment_date')
            ->between(
                start: $now->copy()->subMonths(11)->startOfMonth(),
                end: $now->copy()->endOfMonth(),
            )
            ->perMonth()
            ->sum('amount');

        return Inertia::render('Reports/Collections', [
            'unpaid' => $unpaid,
            'avgDelays' => $avgDelays,
            'recoveryRate' => $recoveryRate,
            'paidOnTime' => $paidOnTime,
            'paidLate' => $paidLate,
            'cashFlow' => $cashFlow->map(fn (TrendValue $v) => ['date' => $v->date, 'value' => (float) $v->aggregate]),
        ]);
    }

    public function exportProfitability(Request $request)
    {
        $data = $this->getProfitabilityData($request);

        return Excel::download(new ProfitabilityExport($data->toArray()), 'rentabilite-produits.xlsx');
    }

    public function exportCollections()
    {
        $data = $this->getCollectionsData();

        return Excel::download(new CollectionsExport($data->toArray()), 'encaissements.xlsx');
    }

    private function getProfitabilityData(Request $request)
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $clientId = $request->input('client_id');
        $category = $request->input('category');

        return DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('products', 'invoice_items.product_id', '=', 'products.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->when($dateFrom, fn ($q) => $q->whereDate('invoices.issued_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoices.issued_at', '<=', $dateTo))
            ->when($clientId, fn ($q) => $q->where('invoices.client_id', $clientId))
            ->when($category, fn ($q) => $q->where('products.category', $category))
            ->select(
                'products.id', 'products.name', 'products.reference', 'products.category',
                DB::raw('SUM(invoice_items.quantity) as qty_sold'),
                DB::raw('SUM(invoice_items.total_price) as revenue'),
                DB::raw('SUM(products.purchase_price * invoice_items.quantity) as cost'),
            )
            ->groupBy('products.id', 'products.name', 'products.reference', 'products.category')
            ->get()
            ->map(function ($row) {
                $grossMargin = $row->revenue - $row->cost;
                $grossPct = $row->revenue > 0 ? round($grossMargin / $row->revenue * 100, 1) : 0;
                $irAmount = round($row->revenue * 1.1925 * 0.055, 2);
                $netMargin = $grossMargin - $irAmount;
                $netPct = $row->revenue > 0 ? round($netMargin / $row->revenue * 100, 1) : 0;
                return [
                    'name' => $row->name, 'reference' => $row->reference, 'category' => $row->category,
                    'qty_sold' => (int) $row->qty_sold, 'revenue' => (float) $row->revenue, 'cost' => (float) $row->cost,
                    'gross_margin' => $grossMargin, 'gross_pct' => $grossPct,
                    'ir_amount' => $irAmount, 'net_margin' => $netMargin, 'net_pct' => $netPct,
                ];
            })->sortByDesc('net_margin')->values();
    }

    private function getCollectionsData()
    {
        $now = Carbon::now();

        return Invoice::with('client:id,raison_sociale')
            ->whereIn('status', ['emise', 'partiellement_payee', 'en_retard'])
            ->withSum('payments', 'amount')
            ->latest('due_at')
            ->get()
            ->map(function ($inv) use ($now) {
                $remaining = $inv->total_ttc - ($inv->payments_sum_amount ?? 0);
                $daysOverdue = $inv->due_at ? $now->diffInDays($inv->due_at, false) : 0;
                return [
                    'invoice_number' => $inv->invoice_number,
                    'client' => $inv->client->raison_sociale ?? '—',
                    'total_ttc' => (float) $inv->total_ttc,
                    'paid' => (float) ($inv->payments_sum_amount ?? 0),
                    'remaining' => $remaining,
                    'due_at' => $inv->due_at?->format('Y-m-d'),
                    'days_overdue' => max(0, -$daysOverdue),
                    'needs_reminder' => $daysOverdue < -30,
                ];
            });
    }

    private function periodStats(Carbon $start, Carbon $end): array
    {
        $invoices = Invoice::whereNotIn('status', ['brouillon', 'annulee'])
            ->whereBetween('issued_at', [$start, $end]);

        $totalHt = (float) (clone $invoices)->sum('total_ht');
        $totalTtc = (float) (clone $invoices)->sum('total_ttc');
        $totalIr = (float) (clone $invoices)->sum('ir_amount');
        $totalNet = (float) (clone $invoices)->sum('net_amount');
        $invoiceCount = (clone $invoices)->count();

        $paidCount = (clone $invoices)->where('status', 'payee')->count();
        $overdueCount = (clone $invoices)->where('status', 'en_retard')->count();

        $totalPaid = Payment::whereBetween('payment_date', [$start, $end])->sum('amount');
        $totalInvoiced = $totalTtc;
        $recoveryRate = $totalInvoiced > 0 ? round($totalPaid / $totalInvoiced * 100, 1) : 0;

        $cost = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->leftJoin('products', 'invoice_items.product_id', '=', 'products.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->whereBetween('invoices.issued_at', [$start, $end])
            ->sum(DB::raw('COALESCE(products.purchase_price, 0) * invoice_items.quantity'));

        $operatingMargin = $totalHt - $cost - $totalIr;

        return compact(
            'totalHt', 'totalTtc', 'totalIr', 'totalNet',
            'invoiceCount', 'paidCount', 'overdueCount',
            'recoveryRate', 'cost', 'operatingMargin'
        );
    }
}
