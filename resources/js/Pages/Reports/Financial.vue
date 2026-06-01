<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({ monthly: Object, monthlyPrev: Object, trendCurrent: Array, trendPrev: Array, clientProfitability: Array, year: Number, month: Number, filters: Object });

const selectedYear = ref(props.year);
const selectedMonth = ref(props.month);
const months = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

watch([selectedYear, selectedMonth], () => {
    router.get(route('reports.financial'), { year: selectedYear.value, month: selectedMonth.value }, { preserveState: true, replace: true });
});

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v || 0); }
function marginColor(pct) { return pct >= 20 ? 'text-green-700' : pct >= 10 ? 'text-yellow-700' : 'text-red-700'; }

function variation(current, prev) {
    if (!prev || prev === 0) return current > 0 ? 100 : 0;
    return Math.round(((current - prev) / prev) * 100);
}

// N vs N-1 chart
const trendOptions = computed(() => ({
    chart: { type: 'line', height: 350, toolbar: { show: false }, fontFamily: 'inherit' },
    xaxis: { categories: months },
    yaxis: { labels: { formatter: v => fmt(v) } },
    stroke: { width: [3, 2], dashArray: [0, 5] },
    colors: ['#6366f1', '#9ca3af'],
    legend: { position: 'top' },
    tooltip: { y: { formatter: v => fmt(v) } },
}));
const trendSeries = computed(() => [
    { name: `${selectedYear.value}`, data: props.trendCurrent.map(d => d.value) },
    { name: `${selectedYear.value - 1}`, data: props.trendPrev.map(d => d.value) },
]);
</script>

<template>
    <Head title="Rapport financier" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Rapport financier périodique</h1></template>

        <div class="space-y-6">
            <!-- Period selector -->
            <div class="flex gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Mois</label>
                    <select v-model="selectedMonth" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option v-for="(m, i) in months" :key="i" :value="i + 1">{{ m }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Année</label>
                    <select v-model="selectedYear" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option v-for="y in [year - 1, year, year + 1]" :key="y" :value="y">{{ y }}</option>
                    </select>
                </div>
            </div>

            <!-- Monthly KPIs -->
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Synthèse — {{ months[selectedMonth - 1] }} {{ selectedYear }}</h2>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    <StatCard title="CA HT" :value="fmt(monthly.totalHt)" :trend="variation(monthly.totalHt, monthlyPrev.totalHt)" color="blue" />
                    <StatCard title="CA TTC" :value="fmt(monthly.totalTtc)" color="indigo" />
                    <StatCard title="Charges (coûts)" :value="fmt(monthly.cost)" color="red" />
                    <StatCard title="IR prélevé" :value="fmt(monthly.totalIr)" color="red" />
                    <StatCard title="Marge opérationnelle" :value="fmt(monthly.operatingMargin)" :color="monthly.operatingMargin > 0 ? 'green' : 'red'" />
                    <StatCard title="Factures émises" :value="monthly.invoiceCount" color="blue" />
                    <StatCard title="Factures payées" :value="monthly.paidCount" color="green" />
                    <StatCard title="Taux recouvrement" :value="`${monthly.recoveryRate}%`" :color="monthly.recoveryRate >= 80 ? 'green' : 'yellow'" />
                </div>
            </div>

            <!-- N vs N-1 chart -->
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-4">Comparatif CA — {{ selectedYear }} vs {{ selectedYear - 1 }}</h3>
                <VueApexCharts type="line" height="350" :options="trendOptions" :series="trendSeries" />
            </div>

            <!-- Client profitability -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200 overflow-x-auto">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Rentabilité par client — {{ selectedYear }}</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Client</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Factures</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">CA HT</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coûts</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">IR</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coût SAV</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Rentabilité nette</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="c in clientProfitability" :key="c.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium">
                                <Link :href="route('clients.show', c.id)" class="text-indigo-600 hover:text-indigo-800">{{ c.raison_sociale }}</Link>
                            </td>
                            <td class="px-4 py-3 text-right text-sm">{{ c.invoice_count }}</td>
                            <td class="px-4 py-3 text-right text-sm">{{ fmt(c.total_ht) }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-600">{{ fmt(c.cost) }}</td>
                            <td class="px-4 py-3 text-right text-sm text-red-600">{{ fmt(c.total_ir) }}</td>
                            <td class="px-4 py-3 text-right text-sm text-orange-600">{{ fmt(c.sav_cost) }}</td>
                            <td class="px-4 py-3 text-right text-sm font-semibold" :class="marginColor(c.net_pct)">
                                {{ fmt(c.net_profit) }} <span class="text-xs">({{ c.net_pct }}%)</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="!clientProfitability.length" class="px-6 py-8 text-center text-sm text-gray-500">Aucune donnée.</div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
