<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({ financial: Object, sav: Object, topClients: Array, caTrend: Array, caTrend6: Array, savTrend: Array });

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(v || 0); }

// CA 12 months
const caOptions = computed(() => ({
    chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
    xaxis: { categories: props.caTrend.map(d => d.date) },
    yaxis: { labels: { formatter: v => fmt(v) } },
    stroke: { curve: 'smooth', width: 2 },
    fill: { type: 'gradient', gradient: { opacityFrom: 0.4, opacityTo: 0.05 } },
    colors: ['#6366f1'],
    dataLabels: { enabled: false },
    tooltip: { y: { formatter: v => fmt(v) } },
}));
const caSeries = computed(() => [{ name: 'CA TTC', data: props.caTrend.map(d => d.value) }]);

// SAV trend
const savOptions = computed(() => ({
    chart: { type: 'bar', height: 250, toolbar: { show: false }, fontFamily: 'inherit' },
    xaxis: { categories: props.savTrend.map(d => d.date) },
    colors: ['#f59e0b'],
    dataLabels: { enabled: false },
}));
const savSeries = computed(() => [{ name: 'Tickets SAV', data: props.savTrend.map(d => d.value) }]);

const f = props.financial;
const s = props.sav;
</script>

<template>
    <Head title="Rapport Direction" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Rapport de synthèse — Direction</h1></template>

        <div class="space-y-6">
            <!-- Financial KPIs -->
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Synthèse financière globale</h2>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    <StatCard title="CA TTC" :value="fmt(f.caTotal)" color="indigo" />
                    <StatCard title="Charges" :value="fmt(f.totalCost)" color="red" />
                    <StatCard title="IR prélevé" :value="fmt(f.totalIr)" color="red" />
                    <StatCard title="Coût SAV" :value="fmt(f.totalSavCost)" color="yellow" />
                    <StatCard title="Marge opérationnelle" :value="fmt(f.operatingMargin)" :color="f.operatingMargin > 0 ? 'green' : 'red'" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <StatCard title="Factures" :value="f.invoiceCount" color="blue" />
                <StatCard title="Total encaissé" :value="fmt(f.totalPaid)" color="green" />
                <StatCard title="Taux recouvrement" :value="`${f.recoveryRate}%`" :color="f.recoveryRate >= 80 ? 'green' : 'yellow'" />
                <StatCard title="Net à percevoir" :value="fmt(f.totalNet)" color="indigo" />
            </div>

            <!-- CA trend -->
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-4">Tendance CA — 12 mois</h3>
                <VueApexCharts type="area" height="300" :options="caOptions" :series="caSeries" />
            </div>

            <!-- Commercial + SAV side by side -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Top clients -->
                <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                    <div class="border-b border-gray-100 px-6 py-4">
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Performance commerciale — Top clients</h3>
                    </div>
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">#</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Client</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">CA TTC</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="(c, i) in topClients" :key="i">
                                <td class="px-6 py-3 text-sm font-bold text-indigo-600">{{ i + 1 }}</td>
                                <td class="px-6 py-3 text-sm font-medium text-gray-900">{{ c.raison_sociale }}</td>
                                <td class="px-6 py-3 text-right text-sm font-semibold">{{ fmt(c.total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- SAV summary -->
                <div class="space-y-4">
                    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Performance SAV</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <StatCard title="Total tickets" :value="s.total" color="blue" />
                            <StatCard title="Résolus" :value="s.resolved" color="green" />
                            <StatCard title="Délai moyen" :value="`${s.avgResolution}h`" :color="s.avgResolution <= 48 ? 'green' : 'red'" />
                            <StatCard title="Coût total SAV" :value="fmt(s.totalCost)" color="red" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- SAV trend -->
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-4">Tendance tickets SAV — 12 mois</h3>
                <VueApexCharts type="bar" height="250" :options="savOptions" :series="savSeries" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
