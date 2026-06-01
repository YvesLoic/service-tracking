<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({
    kpis: Object,
    caMonthly: Array,
    caByCategory: Array,
    topClients: Array,
    alerts: Object,
    filters: Object,
    periodLabel: String,
});

const user = computed(() => usePage().props.auth.user);

// Period filter state
const period = ref(props.filters.period || 'year');
const year = ref(props.filters.year || new Date().getFullYear());
const quarter = ref(props.filters.quarter || Math.ceil((new Date().getMonth() + 1) / 3));
const semester = ref(props.filters.semester || (new Date().getMonth() < 6 ? 1 : 2));
const month = ref(props.filters.month || new Date().getMonth() + 1);
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');

const months = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

function applyFilter() {
    const params = { period: period.value, year: year.value };
    if (period.value === 'quarter') params.quarter = quarter.value;
    if (period.value === 'semester') params.semester = semester.value;
    if (period.value === 'month') params.month = month.value;
    if (period.value === 'custom') {
        if (dateFrom.value) params.date_from = dateFrom.value;
        if (dateTo.value) params.date_to = dateTo.value;
    }
    router.get(route('dashboard'), params, { preserveState: true, replace: true });
}

watch([period, year, quarter, semester, month], applyFilter);

function fmt(v) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v || 0);
}
function fmtDate(d) {
    return d ? new Date(d).toLocaleDateString('fr-FR') : '—';
}

// CA Monthly chart
const caChartOptions = computed(() => ({
    chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
    xaxis: { categories: props.caMonthly.map(d => d.date), labels: { style: { fontSize: '11px' } } },
    yaxis: { labels: { formatter: v => fmt(v), style: { fontSize: '11px' } } },
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05 } },
    colors: ['#6366f1'],
    tooltip: { y: { formatter: v => fmt(v) } },
}));
const caChartSeries = computed(() => [{ name: 'CA TTC', data: props.caMonthly.map(d => d.value) }]);

// CA by category pie
const pieOptions = computed(() => ({
    chart: { type: 'donut', height: 300, fontFamily: 'inherit' },
    labels: props.caByCategory.map(c => c.category),
    colors: ['#6366f1', '#3b82f6', '#f59e0b'],
    legend: { position: 'bottom' },
    tooltip: { y: { formatter: v => fmt(v) } },
}));
const pieSeries = computed(() => props.caByCategory.map(c => c.total));

const priorityColors = { basse: 'gray', moyenne: 'blue', haute: 'orange', critique: 'red' };
</script>

<template>
    <Head title="Tableau de bord" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-bold text-gray-900">Tableau de bord</h1>
        </template>

        <div class="space-y-6">
            <!-- Welcome + Period filter -->
            <div class="rounded-xl border border-indigo-100 bg-gradient-to-r from-indigo-50 to-white p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Bienvenue, {{ user?.name }}</h2>
                        <p class="mt-1 text-sm text-gray-600">Période : <span class="font-medium text-indigo-700">{{ periodLabel }}</span></p>
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <!-- Période -->
                        <div>
                            <label class="block text-xs font-medium text-gray-500">Période</label>
                            <select v-model="period" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="year">Année</option>
                                <option value="semester">Semestre</option>
                                <option value="quarter">Trimestre</option>
                                <option value="month">Mois</option>
                                <option value="custom">Personnalisée</option>
                            </select>
                        </div>

                        <!-- Année -->
                        <div>
                            <label class="block text-xs font-medium text-gray-500">Année</label>
                            <select v-model.number="year" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option v-for="y in [year - 2, year - 1, year, year + 1]" :key="y" :value="y">{{ y }}</option>
                            </select>
                        </div>

                        <!-- Trimestre -->
                        <div v-if="period === 'quarter'">
                            <label class="block text-xs font-medium text-gray-500">Trimestre</label>
                            <select v-model.number="quarter" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option :value="1">T1 (Jan-Mar)</option>
                                <option :value="2">T2 (Avr-Jun)</option>
                                <option :value="3">T3 (Jul-Sep)</option>
                                <option :value="4">T4 (Oct-Déc)</option>
                            </select>
                        </div>

                        <!-- Semestre -->
                        <div v-if="period === 'semester'">
                            <label class="block text-xs font-medium text-gray-500">Semestre</label>
                            <select v-model.number="semester" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option :value="1">S1 (Jan-Jun)</option>
                                <option :value="2">S2 (Jul-Déc)</option>
                            </select>
                        </div>

                        <!-- Mois -->
                        <div v-if="period === 'month'">
                            <label class="block text-xs font-medium text-gray-500">Mois</label>
                            <select v-model.number="month" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option v-for="(m, i) in months" :key="i" :value="i + 1">{{ m }}</option>
                            </select>
                        </div>

                        <!-- Custom dates -->
                        <template v-if="period === 'custom'">
                            <div>
                                <label class="block text-xs font-medium text-gray-500">Du</label>
                                <input v-model="dateFrom" type="date" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500">Au</label>
                                <input v-model="dateTo" type="date" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            </div>
                            <button @click="applyFilter" class="mt-auto rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Appliquer</button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- KPIs -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard title="CA période" :value="fmt(kpis.caTotal)" color="indigo" icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                <StatCard title="CA du mois en cours" :value="fmt(kpis.caMois)" color="blue" icon="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                <StatCard title="Prestations réalisées" :value="kpis.nbPrestations" color="green" icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                <StatCard title="Marge moyenne" :value="`${kpis.margeAvgPct}%`" :color="kpis.margeAvgPct >= 20 ? 'green' : kpis.margeAvgPct >= 10 ? 'yellow' : 'red'" icon="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                <StatCard title="Factures impayées" :value="kpis.facturesImpayees" color="red" icon="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                <StatCard title="Montant impayés" :value="fmt(kpis.montantImpayes)" color="red" icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                <StatCard title="Tickets SAV ouverts" :value="kpis.ticketsSavOuverts" color="yellow" icon="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
            </div>

            <!-- Charts -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-4">Evolution du CA — {{ periodLabel }}</h3>
                    <VueApexCharts type="area" height="300" :options="caChartOptions" :series="caChartSeries" />
                </div>
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-4">Répartition du CA</h3>
                    <VueApexCharts v-if="caByCategory.length" type="donut" height="300" :options="pieOptions" :series="pieSeries" />
                    <p v-else class="py-12 text-center text-sm text-gray-400">Aucune donnée</p>
                </div>
            </div>

            <!-- Top 5 clients -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Top 5 clients — {{ periodLabel }}</h3>
                </div>
                <div v-if="!topClients.length" class="px-6 py-8 text-center text-sm text-gray-400">Aucune donnée</div>
                <table v-else class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Client</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">CA facturé</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="(client, i) in topClients" :key="client.id" class="hover:bg-gray-50">
                            <td class="px-6 py-3 text-sm font-bold text-indigo-600">{{ i + 1 }}</td>
                            <td class="px-6 py-3 text-sm font-medium text-gray-900">
                                <Link :href="route('clients.show', client.id)" class="hover:text-indigo-600">{{ client.raison_sociale }}</Link>
                            </td>
                            <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">{{ fmt(client.total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Alerts -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                    <div class="flex items-center gap-2 border-b border-gray-100 px-6 py-4">
                        <span class="flex h-2.5 w-2.5 rounded-full bg-red-500"></span>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Factures impayées > 30j</h3>
                    </div>
                    <div v-if="!alerts.facturesRetard.length" class="px-6 py-6 text-center text-sm text-gray-400">Aucune alerte</div>
                    <ul v-else class="divide-y divide-gray-50">
                        <li v-for="f in alerts.facturesRetard" :key="f.id" class="flex items-center justify-between px-6 py-3 text-sm">
                            <div>
                                <Link :href="route('invoices.show', f.id)" class="font-medium text-indigo-600 hover:text-indigo-800">{{ f.invoice_number }}</Link>
                                <span class="ml-2 text-gray-500">{{ f.client?.raison_sociale }}</span>
                            </div>
                            <span class="font-semibold text-red-600">{{ fmt(f.total_ttc) }}</span>
                        </li>
                    </ul>
                </div>

                <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                    <div class="flex items-center gap-2 border-b border-gray-100 px-6 py-4">
                        <span class="flex h-2.5 w-2.5 rounded-full bg-yellow-500"></span>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">BC en attente de validation</h3>
                    </div>
                    <div v-if="!alerts.bcEnAttente.length" class="px-6 py-6 text-center text-sm text-gray-400">Aucune alerte</div>
                    <ul v-else class="divide-y divide-gray-50">
                        <li v-for="bc in alerts.bcEnAttente" :key="bc.id" class="flex items-center justify-between px-6 py-3 text-sm">
                            <div>
                                <Link :href="route('purchase-orders.show', bc.id)" class="font-medium text-indigo-600 hover:text-indigo-800">{{ bc.reference }}</Link>
                                <span class="ml-2 text-gray-500">{{ bc.client?.raison_sociale }}</span>
                            </div>
                            <span class="font-medium text-gray-900">{{ fmt(bc.total_ttc) }}</span>
                        </li>
                    </ul>
                </div>

                <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                    <div class="flex items-center gap-2 border-b border-gray-100 px-6 py-4">
                        <span class="flex h-2.5 w-2.5 rounded-full bg-yellow-400"></span>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Garanties expirant sous 15j</h3>
                    </div>
                    <div v-if="!alerts.garantiesExpirantes.length" class="px-6 py-6 text-center text-sm text-gray-400">Aucune alerte</div>
                    <ul v-else class="divide-y divide-gray-50">
                        <li v-for="g in alerts.garantiesExpirantes" :key="g.id" class="flex items-center justify-between px-6 py-3 text-sm">
                            <div>
                                <span class="font-medium text-gray-900">{{ g.product?.name }}</span>
                                <span class="ml-2 text-gray-500">{{ g.client?.raison_sociale }}</span>
                            </div>
                            <span class="text-yellow-700 font-medium">{{ fmtDate(g.end_date) }}</span>
                        </li>
                    </ul>
                </div>

                <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                    <div class="flex items-center gap-2 border-b border-gray-100 px-6 py-4">
                        <span class="flex h-2.5 w-2.5 rounded-full bg-red-500"></span>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Tickets SAV > 48h non résolus</h3>
                    </div>
                    <div v-if="!alerts.ticketsRetard.length" class="px-6 py-6 text-center text-sm text-gray-400">Aucune alerte</div>
                    <ul v-else class="divide-y divide-gray-50">
                        <li v-for="t in alerts.ticketsRetard" :key="t.id" class="flex items-center justify-between px-6 py-3 text-sm">
                            <div>
                                <span class="font-medium text-gray-900">{{ t.ticket_number }}</span>
                                <span class="ml-2 text-gray-500">{{ t.product?.name }} — {{ t.client?.raison_sociale }}</span>
                            </div>
                            <StatusBadge :label="t.priority" :color="priorityColors[t.priority] || 'gray'" />
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
