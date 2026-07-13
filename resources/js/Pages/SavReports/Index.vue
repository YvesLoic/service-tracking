<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({ kpis: Object, faultByProduct: Array, faultDistribution: Array, costByProduct: Array, costByClient: Array, delayByFault: Array, delayByTech: Array, ticketTrend: Array, slaBreachCount: Number });

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(v || 0); }

// Fault distribution pie
const faultPieOptions = computed(() => ({
    chart: { type: 'donut', height: 300, fontFamily: 'inherit' },
    labels: props.faultDistribution.map(f => f.type),
    colors: ['#ef4444', '#f59e0b', '#6366f1', '#8b5cf6', '#3b82f6', '#9ca3af'],
    legend: { position: 'bottom' },
}));
const faultPieSeries = computed(() => props.faultDistribution.map(f => f.count));

// Ticket trend
const trendOptions = computed(() => ({
    chart: { type: 'bar', height: 250, toolbar: { show: false }, fontFamily: 'inherit' },
    xaxis: { categories: props.ticketTrend.map(d => d.date) },
    colors: ['#f59e0b'],
    dataLabels: { enabled: false },
}));
const trendSeries = computed(() => [{ name: 'Tickets', data: props.ticketTrend.map(d => d.value) }]);
</script>

<template>
    <Head title="Reporting SAV" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Reporting SAV</h1></template>

        <div class="space-y-6">
            <!-- KPIs -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                <StatCard title="Ouverts" :value="kpis.openCount" color="blue" />
                <StatCard title="En cours" :value="kpis.inProgressCount" color="yellow" />
                <StatCard title="Résolus" :value="kpis.resolvedCount" color="green" />
                <StatCard title="Délai moyen" :value="`${kpis.avgResolution}h`" :color="kpis.avgResolution <= 48 ? 'green' : 'red'" />
                <StatCard title="Coût SAV mois" :value="fmt(kpis.costThisMonth)" color="red" />
                <StatCard title="Respect SLA" :value="`${kpis.slaRate}%`" :color="kpis.slaRate >= 80 ? 'green' : 'red'" />
            </div>

            <!-- Charts -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-4">Répartition par type de panne</h3>
                    <VueApexCharts v-if="faultDistribution.length" type="donut" height="300" :options="faultPieOptions" :series="faultPieSeries" />
                    <p v-else class="py-12 text-center text-sm text-gray-400">Aucune donnée</p>
                </div>
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-4">Tickets par mois (12 mois)</h3>
                    <VueApexCharts type="bar" height="250" :options="trendOptions" :series="trendSeries" />
                </div>
            </div>

            <!-- Fault rate by product -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200 overflow-x-auto">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Taux de pannes et rentabilité corrigée par produit</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Produit</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Vendues</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Tickets</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Taux panne</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Marge nette</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coût SAV</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Rentabilité réelle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="p in faultByProduct" :key="p.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm"><span class="font-medium text-gray-900">{{ p.name }}</span> <span class="text-xs text-gray-400">{{ p.reference }}</span></td>
                            <td class="px-4 py-3 text-right text-sm">{{ p.units_sold }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium" :class="p.ticket_count > 0 ? 'text-red-600' : ''">{{ p.ticket_count }}</td>
                            <td class="px-4 py-3 text-right text-sm font-semibold" :class="p.fault_rate > 10 ? 'text-red-600' : p.fault_rate > 5 ? 'text-yellow-600' : 'text-green-600'">{{ p.fault_rate }}%</td>
                            <td class="px-4 py-3 text-right text-sm">{{ fmt(p.net_margin) }}</td>
                            <td class="px-4 py-3 text-right text-sm" :class="p.sav_cost > 0 ? 'text-orange-600 font-medium' : 'text-gray-400'">{{ fmt(p.sav_cost) }}</td>
                            <td class="px-4 py-3 text-right text-sm font-semibold" :class="p.real_pct >= 20 ? 'text-green-700' : p.real_pct >= 10 ? 'text-yellow-700' : 'text-red-700'">{{ fmt(p.real_profit) }} <span class="text-xs">({{ p.real_pct }}%)</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Cost by product & Delay by tech side by side -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                    <div class="border-b border-gray-100 px-6 py-4"><h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Coût SAV par produit</h3></div>
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Produit</th><th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coût total</th></tr></thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="c in costByProduct" :key="c.name"><td class="px-6 py-3 text-sm">{{ c.name }}</td><td class="px-6 py-3 text-right text-sm font-medium text-red-600">{{ fmt(c.total_cost) }}</td></tr>
                        </tbody>
                    </table>
                    <div v-if="!costByProduct.length" class="px-6 py-6 text-center text-sm text-gray-400">Aucune donnée</div>
                </div>

                <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                    <div class="border-b border-gray-100 px-6 py-4"><h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Performance par technicien</h3></div>
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Technicien</th><th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Tickets</th><th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Délai moyen</th></tr></thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="d in delayByTech" :key="d.id"><td class="px-6 py-3 text-sm font-medium">{{ d.name }}</td><td class="px-6 py-3 text-right text-sm">{{ d.ticket_count }}</td><td class="px-6 py-3 text-right text-sm font-medium" :class="d.avg_hours > 48 ? 'text-red-600' : 'text-green-600'">{{ Math.round(d.avg_hours) }}h</td></tr>
                        </tbody>
                    </table>
                    <div v-if="!delayByTech.length" class="px-6 py-6 text-center text-sm text-gray-400">Aucune donnée</div>
                </div>
            </div>

            <!-- Cost by client (under warranty) -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4"><h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Coût SAV par client (sous garantie)</h3></div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50"><tr><th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Client</th><th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coût total</th></tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="c in costByClient" :key="c.id"><td class="px-6 py-3 text-sm font-medium"><Link :href="route('clients.show', c.id)" class="text-indigo-600 hover:text-indigo-800">{{ c.raison_sociale }}</Link></td><td class="px-6 py-3 text-right text-sm font-medium text-red-600">{{ fmt(c.total_cost) }}</td></tr>
                    </tbody>
                </table>
                <div v-if="!costByClient.length" class="px-6 py-6 text-center text-sm text-gray-400">Aucune donnée</div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
