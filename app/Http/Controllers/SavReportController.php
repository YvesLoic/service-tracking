<?php

namespace App\Http\Controllers;

use App\Models\SavTicket;
use App\Models\SlaConfig;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SavReportController extends Controller
{
    public function index()
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();

        // KPIs
        $openCount = SavTicket::whereNotIn('status', ['resolu', 'non_reparable', 'cloture'])->count();
        $resolvedCount = SavTicket::whereIn('status', ['resolu', 'cloture'])->count();
        $inProgressCount = SavTicket::whereIn('status', ['assigne', 'diagnostic', 'reparation'])->count();

        $avgResolution = SavTicket::whereNotNull('resolved_at')
            ->select(DB::raw('AVG((julianday(resolved_at) - julianday(opened_at)) * 24) as avg_hours'))
            ->value('avg_hours');

        $costThisMonth = SavTicket::whereDate('resolved_at', '>=', $startOfMonth)->sum('total_cost');

        // Fault rate by product
        $faultByProduct = DB::table('sav_tickets')
            ->join('products', 'sav_tickets.product_id', '=', 'products.id')
            ->select(
                'products.id', 'products.name', 'products.reference',
                DB::raw('COUNT(sav_tickets.id) as ticket_count'),
            )
            ->groupBy('products.id', 'products.name', 'products.reference')
            ->orderByDesc('ticket_count')
            ->get()
            ->map(function ($row) {
                $unitsSold = (int) DB::table('invoice_items')
                    ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
                    ->where('invoice_items.product_id', $row->id)
                    ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
                    ->sum('invoice_items.quantity');

                $revenue = (float) DB::table('invoice_items')
                    ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
                    ->where('invoice_items.product_id', $row->id)
                    ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
                    ->sum('invoice_items.total_price');

                $cost = (float) DB::table('invoice_items')
                    ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
                    ->join('products', 'invoice_items.product_id', '=', 'products.id')
                    ->where('invoice_items.product_id', $row->id)
                    ->whereNotIn('invoices.status', ['brouillon', 'annulee'])
                    ->sum(DB::raw('products.purchase_price * invoice_items.quantity'));

                $savCost = (float) SavTicket::where('product_id', $row->id)
                    ->where('is_under_warranty', true)->sum('total_cost');

                $netMargin = $revenue - $cost - round($revenue * 1.1925 * 0.055, 2);
                $realProfit = $netMargin - $savCost;

                $row->units_sold = $unitsSold;
                $row->fault_rate = $unitsSold > 0 ? round($row->ticket_count / $unitsSold * 100, 1) : 0;
                $row->revenue = $revenue;
                $row->net_margin = round($netMargin, 2);
                $row->sav_cost = $savCost;
                $row->real_profit = round($realProfit, 2);
                $row->real_pct = $revenue > 0 ? round($realProfit / $revenue * 100, 1) : 0;
                return $row;
            });

        // Fault type distribution
        $faultDistribution = SavTicket::select('fault_type', DB::raw('COUNT(*) as count'))
            ->groupBy('fault_type')
            ->get();

        // Cost by product
        $costByProduct = DB::table('sav_tickets')
            ->join('products', 'sav_tickets.product_id', '=', 'products.id')
            ->whereNotNull('sav_tickets.total_cost')
            ->select('products.name', DB::raw('SUM(sav_tickets.total_cost) as total_cost'))
            ->groupBy('products.name')
            ->orderByDesc('total_cost')
            ->get();

        // Cost by client (under warranty only)
        $costByClient = DB::table('sav_tickets')
            ->join('clients', 'sav_tickets.client_id', '=', 'clients.id')
            ->where('sav_tickets.is_under_warranty', true)
            ->whereNotNull('sav_tickets.total_cost')
            ->select('clients.id', 'clients.raison_sociale', DB::raw('SUM(sav_tickets.total_cost) as total_cost'))
            ->groupBy('clients.id', 'clients.raison_sociale')
            ->orderByDesc('total_cost')
            ->get();

        // Avg delay by fault type
        $delayByFault = SavTicket::whereNotNull('resolved_at')
            ->select('fault_type', DB::raw('AVG((julianday(resolved_at) - julianday(opened_at)) * 24) as avg_hours'))
            ->groupBy('fault_type')
            ->get();

        // Avg delay by technician
        $delayByTech = DB::table('sav_tickets')
            ->join('users', 'sav_tickets.assigned_to', '=', 'users.id')
            ->whereNotNull('sav_tickets.resolved_at')
            ->select(
                'users.id', 'users.name',
                DB::raw('AVG((julianday(sav_tickets.resolved_at) - julianday(sav_tickets.opened_at)) * 24) as avg_hours'),
                DB::raw('COUNT(sav_tickets.id) as ticket_count'),
            )
            ->groupBy('users.id', 'users.name')
            ->get();

        // SLA compliance
        $slaConfigs = SlaConfig::all()->keyBy(fn ($s) => $s->priority->value);
        $slaBreaches = SavTicket::whereNotNull('resolved_at')->get()->filter(function ($t) use ($slaConfigs) {
            $sla = $slaConfigs[$t->priority->value] ?? null;
            if (!$sla) return false;
            $hours = $t->opened_at->diffInHours($t->resolved_at);
            return $hours > $sla->resolution_time_hours;
        });
        $totalResolved = SavTicket::whereNotNull('resolved_at')->count();
        $slaRate = $totalResolved > 0 ? round((1 - $slaBreaches->count() / $totalResolved) * 100, 1) : 100;

        // Trend tickets per month
        $ticketTrend = Trend::model(SavTicket::class)
            ->dateColumn('opened_at')
            ->between(start: $now->copy()->subMonths(11)->startOfMonth(), end: $now->copy()->endOfMonth())
            ->perMonth()
            ->count();

        $faultLabels = [
            'choc' => 'Choc physique', 'surtension' => 'Surtension', 'defaut_fabrication' => 'Défaut fabrication',
            'usure' => 'Usure', 'probleme_logiciel' => 'Problème logiciel', 'autre' => 'Autre',
        ];

        return Inertia::render('SavReports/Index', [
            'kpis' => [
                'openCount' => $openCount,
                'resolvedCount' => $resolvedCount,
                'inProgressCount' => $inProgressCount,
                'avgResolution' => round($avgResolution ?? 0, 1),
                'costThisMonth' => (float) $costThisMonth,
                'slaRate' => $slaRate,
            ],
            'faultByProduct' => $faultByProduct,
            'faultDistribution' => $faultDistribution->map(function ($r) use ($faultLabels) {
                $key = $r->fault_type instanceof \App\Enums\FaultType ? $r->fault_type->value : $r->fault_type;
                return ['type' => $faultLabels[$key] ?? $key, 'count' => $r->count];
            }),
            'costByProduct' => $costByProduct,
            'costByClient' => $costByClient,
            'delayByFault' => $delayByFault->map(function ($r) use ($faultLabels) {
                $key = $r->fault_type instanceof \App\Enums\FaultType ? $r->fault_type->value : $r->fault_type;
                return ['type' => $faultLabels[$key] ?? $key, 'avg_hours' => round($r->avg_hours, 1)];
            }),
            'delayByTech' => $delayByTech,
            'ticketTrend' => $ticketTrend->map(fn (TrendValue $v) => ['date' => $v->date, 'value' => (int) $v->aggregate]),
            'slaBreachCount' => $slaBreaches->count(),
        ]);
    }
}
