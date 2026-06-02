<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({ products: Array, filters: Object, clients: Array, categories: Object });

const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const clientId = ref(props.filters.client_id || '');
const category = ref(props.filters.category || '');

const categoryLabels = { materiel: 'Matériel', prestation: 'Prestation', consommable: 'Consommable' };

let timeout = null;
watch([dateFrom, dateTo, clientId, category], () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('reports.profitability'), {
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
            client_id: clientId.value || undefined,
            category: category.value || undefined,
        }, { preserveState: true, replace: true });
    }, 500);
});

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(v || 0); }
function marginColor(pct) { return pct >= 20 ? 'text-green-700' : pct >= 10 ? 'text-yellow-700' : 'text-red-700'; }
function marginBg(pct) { return pct >= 20 ? 'bg-green-50' : pct >= 10 ? 'bg-yellow-50' : 'bg-red-50'; }

// Bar chart
const chartOptions = computed(() => ({
    chart: { type: 'bar', height: 350, toolbar: { show: false }, fontFamily: 'inherit' },
    plotOptions: { bar: { horizontal: true, barHeight: '60%' } },
    xaxis: { labels: { formatter: v => fmt(v) } },
    yaxis: { labels: { style: { fontSize: '11px' } } },
    colors: props.products.map(p => p.net_pct >= 20 ? '#16a34a' : p.net_pct >= 10 ? '#ca8a04' : '#dc2626'),
    dataLabels: { enabled: false },
    tooltip: { y: { formatter: v => fmt(v) } },
}));
const chartSeries = computed(() => [{
    name: 'Marge nette',
    data: props.products.map(p => ({ x: p.name, y: p.net_margin })),
}]);
</script>

<template>
    <Head title="Rentabilité par produit" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">Rentabilité par produit</h1>
                <a :href="route('reports.profitability.export', { date_from: dateFrom || undefined, date_to: dateTo || undefined, client_id: clientId || undefined, category: category || undefined })" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                    Export Excel
                </a>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Filters -->
            <div class="flex flex-wrap gap-4 items-end">
                <div><label class="block text-sm font-medium text-gray-700">Date début</label><input v-model="dateFrom" type="date" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" /></div>
                <div><label class="block text-sm font-medium text-gray-700">Date fin</label><input v-model="dateTo" type="date" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" /></div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Client</label>
                    <select v-model="clientId" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Tous</option>
                        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.raison_sociale }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Catégorie</label>
                    <select v-model="category" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Toutes</option>
                        <option v-for="(c, key) in categories" :key="key" :value="c.value">{{ c.label }}</option>
                    </select>
                </div>
            </div>

            <!-- Chart -->
            <div v-if="products.length" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-4">Comparatif marge nette par produit</h3>
                <VueApexCharts type="bar" :height="Math.max(250, products.length * 45)" :options="chartOptions" :series="chartSeries" />
            </div>

            <!-- Table -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Produit</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Catégorie</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Qté vendue</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">CA HT</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coût achat</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Marge brute</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">IR prélevé</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Marge nette</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-gray-500">Rentabilité</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="p in products" :key="p.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm"><span class="font-medium text-gray-900">{{ p.name }}</span> <span class="text-xs text-gray-400 ml-1">{{ p.reference }}</span></td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ categoryLabels[p.category] || p.category }}</td>
                            <td class="px-4 py-3 text-right text-sm">{{ p.qty_sold }}</td>
                            <td class="px-4 py-3 text-right text-sm">{{ fmt(p.revenue) }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-600">{{ fmt(p.cost) }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium" :class="marginColor(p.gross_pct)">{{ fmt(p.gross_margin) }} <span class="text-xs">({{ p.gross_pct }}%)</span></td>
                            <td class="px-4 py-3 text-right text-sm text-red-600">{{ fmt(p.ir_amount) }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium" :class="marginColor(p.net_pct)">{{ fmt(p.net_margin) }} <span class="text-xs">({{ p.net_pct }}%)</span></td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="marginBg(p.net_pct) + ' ' + marginColor(p.net_pct)">
                                    {{ p.net_pct >= 20 ? 'Très rentable' : p.net_pct >= 10 ? 'Correct' : 'Faible' }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="!products.length" class="px-6 py-8 text-center text-sm text-gray-500">Aucune donnée pour les filtres sélectionnés.</div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
