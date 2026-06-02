<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\TicketStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\SavTicket;
use App\Models\Warranty;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $now = Carbon::now();
        $period = $request->input('period', 'year');
        $year = (int) ($request->input('year') ?: $now->year);

        [$periodStart, $periodEnd, $periodLabel] = $this->resolvePeriod($period, $year, $request, $now);

        // Scoped invoice query for the period
        $invoiceScope = fn ($q) => $q->whereNotIn('status', ['brouillon', 'annulee'])
            ->whereDate('issued_at', '>=', $periodStart)
            ->whereDate('issued_at', '<=', $periodEnd);

        // KPIs
        $caTotal = Invoice::where($invoiceScope)->sum('total_ttc');

        $caMois = Invoice::whereNotIn('status', ['brouillon', 'annulee'])
            ->whereDate('issued_at', '>=', $now->copy()->startOfMonth())
            ->whereDate('issued_at', '<=', $now->copy()->endOfMonth())
            ->sum('total_ttc');

        $nbPrestations = Invoice::where($invoiceScope)->count();

        $marginData = Invoice::where($invoiceScope)
            ->select(DB::raw('SUM(total_ht) as total_ht'), DB::raw('SUM(net_amount) as total_net'))
            ->first();
        $margeAvgPct = $marginData->total_ht > 0
            ? round($marginData->total_net / $marginData->total_ht * 100, 1)
            : 0;

        $facturesImpayees = Invoice::whereIn('status', [
            InvoiceStatus::Emise, InvoiceStatus::PartiellementPayee, InvoiceStatus::EnRetard,
        ])->whereDate('issued_at', '>=', $periodStart)
          ->whereDate('issued_at', '<=', $periodEnd)
          ->count();

        $montantImpayes = Invoice::whereIn('status', [
            InvoiceStatus::Emise, InvoiceStatus::PartiellementPayee, InvoiceStatus::EnRetard,
        ])->whereDate('issued_at', '>=', $periodStart)
          ->whereDate('issued_at', '<=', $periodEnd)
          ->sum('total_ttc')
        - Payment::whereHas('invoice', fn ($q) => $q
            ->whereIn('status', [InvoiceStatus::Emise, InvoiceStatus::PartiellementPayee, InvoiceStatus::EnRetard])
            ->whereDate('issued_at', '>=', $periodStart)
            ->whereDate('issued_at', '<=', $periodEnd)
        )->sum('amount');

        $ticketsSavOuverts = SavTicket::whereNotIn('status', [
            TicketStatus::Resolu, TicketStatus::NonReparable, TicketStatus::Cloture,
        ])->whereDate('opened_at', '>=', $periodStart)
          ->whereDate('opened_at', '<=', $periodEnd)
          ->count();

        // Graphique CA mensuel sur la période
        $caMonthly = Trend::model(Invoice::class)
            ->dateColumn('issued_at')
            ->between(start: $periodStart->copy(), end: $periodEnd->copy())
            ->perMonth()
            ->sum('total_ttc');

        // Répartition CA par catégorie (filtrée)
        $caByCategory = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->leftJoin('products', 'invoice_items.product_id', '=', 'products.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->whereDate('invoices.issued_at', '>=', $periodStart)
            ->whereDate('invoices.issued_at', '<=', $periodEnd)
            ->select(
                DB::raw("COALESCE(products.category, 'prestation') as category"),
                DB::raw('SUM(invoice_items.total_price) as total')
            )
            ->groupBy('category')
            ->get();

        // Top 5 clients (filtrée)
        $topClients = DB::table('invoices')
            ->join('clients', 'invoices.client_id', '=', 'clients.id')
            ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
            ->whereDate('invoices.issued_at', '>=', $periodStart)
            ->whereDate('invoices.issued_at', '<=', $periodEnd)
            ->select('clients.id', 'clients.raison_sociale', DB::raw('SUM(invoices.total_ttc) as total'))
            ->groupBy('clients.id', 'clients.raison_sociale')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // Alertes (toujours globales)
        $facturesRetard = Invoice::with('client:id,raison_sociale')
            ->whereIn('status', [InvoiceStatus::Emise, InvoiceStatus::PartiellementPayee])
            ->whereDate('due_at', '<', $now->copy()->subDays(30))
            ->select('id', 'invoice_number', 'client_id', 'total_ttc', 'due_at')
            ->limit(5)->get();

        $bcEnAttente = PurchaseOrder::with('client:id,raison_sociale')
            ->where('status', PurchaseOrderStatus::EnAttente)
            ->select('id', 'reference', 'client_id', 'total_ttc', 'created_at')
            ->limit(5)->get();

        $garantiesExpirantes = Warranty::with('client:id,raison_sociale', 'product:id,name')
            ->where('status', 'active')
            ->whereDate('end_date', '<=', $now->copy()->addDays(15))
            ->whereDate('end_date', '>=', $now)
            ->select('id', 'client_id', 'product_id', 'end_date')
            ->limit(5)->get();

        $ticketsRetard = SavTicket::with('client:id,raison_sociale', 'product:id,name')
            ->whereNotIn('status', [TicketStatus::Resolu, TicketStatus::NonReparable, TicketStatus::Cloture])
            ->where('opened_at', '<', $now->copy()->subHours(48))
            ->select('id', 'ticket_number', 'client_id', 'product_id', 'priority', 'opened_at')
            ->limit(5)->get();

        $categoryLabels = ['materiel' => 'Matériel', 'prestation' => 'Prestation', 'consommable' => 'Consommable'];

        return Inertia::render('Dashboard', [
            'kpis' => [
                'caTotal' => (float) $caTotal,
                'caMois' => (float) $caMois,
                'nbPrestations' => $nbPrestations,
                'margeAvgPct' => $margeAvgPct,
                'facturesImpayees' => $facturesImpayees,
                'montantImpayes' => (float) max(0, $montantImpayes),
                'ticketsSavOuverts' => $ticketsSavOuverts,
            ],
            'caMonthly' => $caMonthly->map(fn (TrendValue $v) => [
                'date' => $v->date,
                'value' => (float) $v->aggregate,
            ]),
            'caByCategory' => $caByCategory->map(fn ($row) => [
                'category' => $categoryLabels[$row->category] ?? $row->category,
                'total' => (float) $row->total,
            ]),
            'topClients' => $topClients,
            'alerts' => [
                'facturesRetard' => $facturesRetard,
                'bcEnAttente' => $bcEnAttente,
                'garantiesExpirantes' => $garantiesExpirantes,
                'ticketsRetard' => $ticketsRetard,
            ],
            'filters' => [
                'period' => $period,
                'year' => $year,
                'quarter' => $request->input('quarter'),
                'semester' => $request->input('semester'),
                'month' => $request->input('month'),
            ],
            'periodLabel' => $periodLabel,
        ]);
    }

    private function resolvePeriod(string $period, int $year, Request $request, Carbon $now): array
    {
        switch ($period) {
            case 'month':
                $month = (int) ($request->input('month') ?: $now->month);
                $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $months = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
                return [$start, $end, $months[$month] . ' ' . $year];

            case 'quarter':
                $quarter = (int) ($request->input('quarter') ?: ceil($now->month / 3));
                $startMonth = ($quarter - 1) * 3 + 1;
                $start = Carbon::createFromDate($year, $startMonth, 1)->startOfMonth();
                $end = $start->copy()->addMonths(2)->endOfMonth();
                return [$start, $end, "T{$quarter} {$year}"];

            case 'semester':
                $semester = (int) ($request->input('semester') ?: ($now->month <= 6 ? 1 : 2));
                $startMonth = $semester === 1 ? 1 : 7;
                $start = Carbon::createFromDate($year, $startMonth, 1)->startOfMonth();
                $end = $start->copy()->addMonths(5)->endOfMonth();
                return [$start, $end, "S{$semester} {$year}"];

            case 'year':
            default:
                $start = Carbon::createFromDate($year, 1, 1)->startOfYear();
                $end = $start->copy()->endOfYear();
                return [$start, $end, "Année {$year}"];

            case 'custom':
                $start = $request->input('date_from')
                    ? Carbon::parse($request->input('date_from'))->startOfDay()
                    : $now->copy()->startOfYear();
                $end = $request->input('date_to')
                    ? Carbon::parse($request->input('date_to'))->endOfDay()
                    : $now->copy()->endOfDay();
                return [$start, $end, $start->format('d/m/Y') . ' — ' . $end->format('d/m/Y')];
        }
    }
}
