<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({ products: Array, clients: Array, recommendations: Object, categoryLabels: Object });

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v || 0); }
function marginColor(pct) { return pct >= 20 ? 'text-green-700' : pct >= 10 ? 'text-yellow-700' : 'text-red-700'; }
function marginBg(pct) { return pct >= 20 ? 'bg-green-50 border-green-200' : pct >= 10 ? 'bg-yellow-50 border-yellow-200' : 'bg-red-50 border-red-200'; }
function decisionLabel(pct) { return pct >= 20 ? 'A développer' : pct >= 10 ? 'A surveiller' : 'A réévaluer'; }
</script>

<template>
    <Head title="Rentabilité réelle" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Tableau comparatif de rentabilité réelle</h1></template>

        <div class="space-y-6">
            <!-- Recommendations -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-green-200 bg-green-50 p-5">
                    <h3 class="text-sm font-semibold text-green-800 mb-2">Produits les plus rentables</h3>
                    <ul v-if="recommendations.topProfitable.length" class="list-disc list-inside text-sm text-green-700">
                        <li v-for="p in recommendations.topProfitable" :key="p">{{ p }}</li>
                    </ul>
                    <p v-else class="text-sm text-green-600">Aucune donnée suffisante</p>
                </div>
                <div class="rounded-xl border border-red-200 bg-red-50 p-5">
                    <h3 class="text-sm font-semibold text-red-800 mb-2">Produits avec taux SAV élevé</h3>
                    <ul v-if="recommendations.highSav.length" class="list-disc list-inside text-sm text-red-700">
                        <li v-for="p in recommendations.highSav" :key="p">{{ p }}</li>
                    </ul>
                    <p v-else class="text-sm text-red-600">Aucun produit avec taux SAV > 10%</p>
                </div>
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-5">
                    <h3 class="text-sm font-semibold text-blue-800 mb-2">Clients les plus rentables</h3>
                    <ul v-if="recommendations.topClients.length" class="list-disc list-inside text-sm text-blue-700">
                        <li v-for="c in recommendations.topClients" :key="c">{{ c }}</li>
                    </ul>
                </div>
                <div class="rounded-xl border border-orange-200 bg-orange-50 p-5">
                    <h3 class="text-sm font-semibold text-orange-800 mb-2">Clients forte consommation SAV</h3>
                    <ul v-if="recommendations.highSavClients.length" class="list-disc list-inside text-sm text-orange-700">
                        <li v-for="c in recommendations.highSavClients" :key="c">{{ c }}</li>
                    </ul>
                    <p v-else class="text-sm text-orange-600">Aucun client avec coût SAV</p>
                </div>
            </div>

            <!-- Products table -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200 overflow-x-auto">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Rentabilité réelle par produit/prestation</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Produit</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Catégorie</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">CA HT</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coûts directs</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">IR 5,5%</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coût SAV</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Rentabilité réelle</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-gray-500">Taux SAV</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-gray-500">Décision</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="p in products" :key="p.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm"><span class="font-medium text-gray-900">{{ p.name }}</span> <span class="text-xs text-gray-400">{{ p.reference }}</span></td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ categoryLabels[p.category] || p.category }}</td>
                            <td class="px-4 py-3 text-right text-sm">{{ fmt(p.revenue) }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-600">{{ fmt(p.direct_cost) }}</td>
                            <td class="px-4 py-3 text-right text-sm text-red-600">{{ fmt(p.ir_amount) }}</td>
                            <td class="px-4 py-3 text-right text-sm" :class="p.sav_cost > 0 ? 'text-orange-600 font-medium' : 'text-gray-400'">{{ fmt(p.sav_cost) }}</td>
                            <td class="px-4 py-3 text-right text-sm font-semibold" :class="marginColor(p.real_pct)">
                                {{ fmt(p.real_profit) }} <span class="text-xs">({{ p.real_pct }}%)</span>
                            </td>
                            <td class="px-4 py-3 text-center text-sm" :class="p.fault_rate > 10 ? 'text-red-600 font-medium' : ''">{{ p.fault_rate }}%</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold" :class="marginBg(p.real_pct) + ' ' + marginColor(p.real_pct)">
                                    {{ decisionLabel(p.real_pct) }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="!products.length" class="px-6 py-8 text-center text-sm text-gray-500">Aucune donnée.</div>
            </div>

            <!-- Clients table -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200 overflow-x-auto">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Clients : CA vs Coût SAV</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Client</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">CA TTC</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Coût SAV</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Net (CA - SAV)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="c in clients" :key="c.id" class="hover:bg-gray-50">
                            <td class="px-6 py-3 text-sm font-medium">
                                <Link :href="route('clients.show', c.id)" class="text-indigo-600 hover:text-indigo-800">{{ c.raison_sociale }}</Link>
                            </td>
                            <td class="px-6 py-3 text-right text-sm">{{ fmt(c.total_ttc) }}</td>
                            <td class="px-6 py-3 text-right text-sm" :class="c.sav_cost > 0 ? 'text-orange-600 font-medium' : 'text-gray-400'">{{ fmt(c.sav_cost) }}</td>
                            <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">{{ fmt(c.net) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
