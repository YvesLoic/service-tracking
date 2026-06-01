<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({ unpaid: Array, avgDelays: Array, recoveryRate: Number, paidOnTime: Number, paidLate: Number, cashFlow: Array });

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v || 0); }
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('fr-FR') : '—'; }

const totalUnpaid = computed(() => props.unpaid.reduce((s, i) => s + i.remaining, 0));
const reminders = computed(() => props.unpaid.filter(i => i.needs_reminder));

// Cash flow chart
const cashFlowOptions = computed(() => ({
    chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
    xaxis: { categories: props.cashFlow.map(d => d.date), labels: { style: { fontSize: '11px' } } },
    yaxis: { labels: { formatter: v => fmt(v) } },
    colors: ['#22c55e'],
    dataLabels: { enabled: false },
    tooltip: { y: { formatter: v => fmt(v) } },
}));
const cashFlowSeries = computed(() => [{ name: 'Encaissements', data: props.cashFlow.map(d => d.value) }]);

const onTimeRate = computed(() => {
    const total = props.paidOnTime + props.paidLate;
    return total > 0 ? Math.round(props.paidOnTime / total * 100) : 0;
});
</script>

<template>
    <Head title="Suivi des encaissements" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">Suivi des encaissements</h1>
                <a :href="route('reports.collections.export')" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                    Export Excel
                </a>
            </div>
        </template>

        <div class="space-y-6">
            <!-- KPIs -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <StatCard title="Taux de recouvrement" :value="`${recoveryRate}%`" :color="recoveryRate >= 80 ? 'green' : 'yellow'" icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                <StatCard title="Montant impayé" :value="fmt(totalUnpaid)" color="red" icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                <StatCard title="Payé dans les délais" :value="`${onTimeRate}%`" :color="onTimeRate >= 70 ? 'green' : 'yellow'" icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                <StatCard title="Relances nécessaires" :value="reminders.length" :color="reminders.length > 0 ? 'red' : 'green'" icon="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </div>

            <!-- Cash flow chart -->
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-4">Flux d'encaissements (12 mois)</h3>
                <VueApexCharts type="bar" height="300" :options="cashFlowOptions" :series="cashFlowSeries" />
            </div>

            <!-- Unpaid invoices -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200 overflow-x-auto">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Factures en attente de paiement</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Facture</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Client</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total TTC</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Payé</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Reste dû</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Échéance</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Retard</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-gray-500">Relance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="inv in unpaid" :key="inv.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm">
                                <Link :href="route('invoices.show', inv.id)" class="font-medium text-indigo-600 hover:text-indigo-800">{{ inv.invoice_number }}</Link>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ inv.client }}</td>
                            <td class="px-4 py-3 text-right text-sm">{{ fmt(inv.total_ttc) }}</td>
                            <td class="px-4 py-3 text-right text-sm text-green-700">{{ fmt(inv.paid) }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium text-red-600">{{ fmt(inv.remaining) }}</td>
                            <td class="px-4 py-3 text-sm">{{ fmtDate(inv.due_at) }}</td>
                            <td class="px-4 py-3 text-right text-sm" :class="inv.days_overdue > 0 ? 'text-red-600 font-medium' : 'text-gray-500'">
                                {{ inv.days_overdue > 0 ? `${inv.days_overdue}j` : '—' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <StatusBadge v-if="inv.needs_reminder" label="A relancer" color="red" />
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="!unpaid.length" class="px-6 py-8 text-center text-sm text-gray-500">Aucune facture impayée.</div>
            </div>

            <!-- Average delays -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Délai moyen de paiement par client</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Client</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Nb paiements</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Délai moyen (jours)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="d in avgDelays" :key="d.id" class="hover:bg-gray-50">
                            <td class="px-6 py-3 text-sm font-medium">
                                <Link :href="route('clients.show', d.id)" class="text-indigo-600 hover:text-indigo-800">{{ d.raison_sociale }}</Link>
                            </td>
                            <td class="px-6 py-3 text-right text-sm text-gray-700">{{ d.payment_count }}</td>
                            <td class="px-6 py-3 text-right text-sm font-medium" :class="d.avg_delay > 30 ? 'text-red-600' : d.avg_delay > 15 ? 'text-yellow-700' : 'text-green-700'">
                                {{ Math.round(d.avg_delay) }}j
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="!avgDelays.length" class="px-6 py-8 text-center text-sm text-gray-500">Aucune donnée.</div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
