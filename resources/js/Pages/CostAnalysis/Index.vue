<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';

const props = defineProps({ invoices: Array, consolidated: Object, categoryBreakdown: Array, filters: Object });

const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');

const categoryLabels = { materiel: 'Matériel', prestation: 'Prestation', consommable: 'Consommable' };

let timeout = null;
watch([dateFrom, dateTo], () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('cost-analysis.index'), {
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        }, { preserveState: true, replace: true });
    }, 500);
});

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v || 0); }
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('fr-FR') : '—'; }
function marginColor(pct) { return pct >= 20 ? 'text-green-700' : pct >= 10 ? 'text-yellow-700' : 'text-red-700'; }
function marginBg(pct) { return pct >= 20 ? 'bg-green-50' : pct >= 10 ? 'bg-yellow-50' : 'bg-red-50'; }
</script>

<template>
    <Head title="Analyse des coûts" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Analyse de la structure des coûts</h1></template>

        <div class="space-y-6">
            <!-- Filters -->
            <div class="flex gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Date début</label>
                    <input v-model="dateFrom" type="date" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Date fin</label>
                    <input v-model="dateTo" type="date" class="mt-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                </div>
            </div>

            <!-- KPIs -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <StatCard title="CA HT" :value="fmt(consolidated.total_ht)" color="blue" :icon="'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'" />
                <StatCard title="IR total prélevé" :value="fmt(consolidated.total_ir)" color="red" :icon="'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'" />
                <StatCard title="Marge brute" :value="`${fmt(consolidated.total_gross_margin)} (${consolidated.gross_margin_pct}%)`" :color="consolidated.gross_margin_pct >= 20 ? 'green' : consolidated.gross_margin_pct >= 10 ? 'yellow' : 'red'" :icon="'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'" />
                <StatCard title="Marge nette" :value="`${fmt(consolidated.total_net_margin)} (${consolidated.net_margin_pct}%)`" :color="consolidated.net_margin_pct >= 20 ? 'green' : consolidated.net_margin_pct >= 10 ? 'yellow' : 'red'" :icon="'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'" />
            </div>

            <!-- Category breakdown -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Comparaison coût/revenu par catégorie</h2>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Catégorie</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">CA HT</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coût d'achat</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Marge</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Marge %</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="cat in categoryBreakdown" :key="cat.category">
                            <td class="px-6 py-3 text-sm font-medium text-gray-900">{{ categoryLabels[cat.category] || cat.category }}</td>
                            <td class="px-6 py-3 text-right text-sm">{{ fmt(cat.revenue) }}</td>
                            <td class="px-6 py-3 text-right text-sm text-gray-600">{{ fmt(cat.cost) }}</td>
                            <td class="px-6 py-3 text-right text-sm font-medium" :class="marginColor(cat.margin_pct)">{{ fmt(cat.margin) }}</td>
                            <td class="px-6 py-3 text-right">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" :class="marginBg(cat.margin_pct) + ' ' + marginColor(cat.margin_pct)">
                                    {{ cat.margin_pct }}%
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="!categoryBreakdown.length" class="px-6 py-8 text-center text-sm text-gray-500">Aucune donnée pour la période sélectionnée.</div>
            </div>

            <!-- Per-invoice table -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Tableau récapitulatif par facture</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Facture</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Client</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">HT</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">TVA</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">TTC</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">IR 5,5%</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Net</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coût</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Marge brute</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Marge nette</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm">
                                    <Link :href="route('invoices.show', inv.id)" class="text-indigo-600 hover:text-indigo-800 font-medium">{{ inv.invoice_number }}</Link>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700">{{ inv.client }}</td>
                                <td class="px-4 py-3 text-right text-sm">{{ fmt(inv.total_ht) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-gray-500">{{ fmt(inv.total_tva) }}</td>
                                <td class="px-4 py-3 text-right text-sm font-medium">{{ fmt(inv.total_ttc) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-red-600">{{ fmt(inv.ir_amount) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-green-700 font-medium">{{ fmt(inv.net_amount) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-gray-600">{{ fmt(inv.cost_of_goods) }}</td>
                                <td class="px-4 py-3 text-right text-sm font-medium" :class="marginColor(inv.gross_margin_pct)">
                                    {{ fmt(inv.gross_margin) }} <span class="text-xs">({{ inv.gross_margin_pct }}%)</span>
                                </td>
                                <td class="px-4 py-3 text-right text-sm font-medium" :class="marginColor(inv.net_margin_pct)">
                                    {{ fmt(inv.net_margin) }} <span class="text-xs">({{ inv.net_margin_pct }}%)</span>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot v-if="invoices.length" class="border-t-2 border-gray-300 bg-gray-50 font-semibold">
                            <tr>
                                <td colspan="2" class="px-4 py-3 text-sm">Total ({{ consolidated.invoice_count }} factures)</td>
                                <td class="px-4 py-3 text-right text-sm">{{ fmt(consolidated.total_ht) }}</td>
                                <td class="px-4 py-3 text-right text-sm">{{ fmt(consolidated.total_tva) }}</td>
                                <td class="px-4 py-3 text-right text-sm">{{ fmt(consolidated.total_ttc) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-red-600">{{ fmt(consolidated.total_ir) }}</td>
                                <td class="px-4 py-3 text-right text-sm text-green-700">{{ fmt(consolidated.total_net) }}</td>
                                <td class="px-4 py-3 text-right text-sm">{{ fmt(consolidated.total_cost) }}</td>
                                <td class="px-4 py-3 text-right text-sm" :class="marginColor(consolidated.gross_margin_pct)">{{ fmt(consolidated.total_gross_margin) }} ({{ consolidated.gross_margin_pct }}%)</td>
                                <td class="px-4 py-3 text-right text-sm" :class="marginColor(consolidated.net_margin_pct)">{{ fmt(consolidated.total_net_margin) }} ({{ consolidated.net_margin_pct }}%)</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div v-if="!invoices.length" class="px-6 py-8 text-center text-sm text-gray-500">Aucune facture pour la période sélectionnée.</div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
