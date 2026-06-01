<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import StatCard from '@/Components/StatCard.vue';

const props = defineProps({ warranty: Object, productWarrantyCount: Number });
const w = props.warranty;

const statusLabels = { active: 'Active', expiree: 'Expirée', reclamation_en_cours: 'Réclamation en cours' };
const statusColors = { active: 'green', expiree: 'gray', reclamation_en_cours: 'orange' };
const ticketStatusLabels = { ouvert: 'Ouvert', assigne: 'Assigné', diagnostic: 'Diagnostic', reparation: 'Réparation', resolu: 'Résolu', non_reparable: 'Non réparable', cloture: 'Clôturé' };
const ticketStatusColors = { ouvert: 'blue', assigne: 'indigo', diagnostic: 'yellow', reparation: 'orange', resolu: 'green', non_reparable: 'red', cloture: 'gray' };

function fmtDate(d) { return d ? new Date(d).toLocaleDateString('fr-FR') : '—'; }
</script>

<template>
    <Head :title="`Garantie — ${w.product?.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <h1 class="text-xl font-semibold text-gray-900">Garantie — {{ w.product?.name }}</h1>
                <StatusBadge :label="statusLabels[w.status] || w.status" :color="statusColors[w.status] || 'gray'" />
            </div>
        </template>

        <div class="mx-auto max-w-4xl space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <StatCard title="Jours restants" :value="w.days_remaining > 0 ? `${w.days_remaining}j` : 'Expirée'" :color="w.days_remaining > 15 ? 'green' : w.days_remaining > 0 ? 'yellow' : 'red'" />
                <StatCard title="Progression" :value="`${w.progress}%`" :color="w.progress >= 90 ? 'red' : 'blue'" />
                <StatCard title="Tickets SAV" :value="w.sav_tickets?.length || 0" :color="(w.sav_tickets?.length || 0) > 0 ? 'red' : 'green'" />
                <StatCard title="Garanties ce produit" :value="productWarrantyCount" color="indigo" />
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Produit</h2>
                    <p class="font-medium text-gray-900">{{ w.product?.name }}</p>
                    <p class="text-sm text-gray-500">Réf: {{ w.product?.reference }}</p>
                </div>
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Client</h2>
                    <p class="font-medium text-gray-900">{{ w.client?.raison_sociale }}</p>
                    <p v-if="w.client?.email" class="text-sm text-gray-500">{{ w.client.email }}</p>
                </div>
            </div>

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Période</h2>
                <div class="flex items-center gap-4 text-sm">
                    <span>Du <strong>{{ fmtDate(w.start_date) }}</strong></span>
                    <span>au <strong>{{ fmtDate(w.end_date) }}</strong></span>
                    <span v-if="w.invoice_item?.invoice" class="text-gray-500">Facture: <Link :href="route('invoices.show', w.invoice_item.invoice.id)" class="text-indigo-600 hover:underline">{{ w.invoice_item.invoice.invoice_number }}</Link></span>
                </div>
                <div class="mt-3 h-3 rounded-full bg-gray-200">
                    <div class="h-3 rounded-full transition-all" :class="w.progress >= 90 ? 'bg-red-500' : w.progress >= 70 ? 'bg-yellow-500' : 'bg-green-500'" :style="{ width: w.progress + '%' }"></div>
                </div>
            </div>

            <!-- SAV tickets -->
            <div v-if="w.sav_tickets?.length" class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Tickets SAV associés</h2>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">N° Ticket</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Technicien</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Ouvert le</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="t in w.sav_tickets" :key="t.id" class="hover:bg-gray-50">
                            <td class="px-6 py-3 text-sm">
                                <Link :href="route('sav-tickets.show', t.id)" class="font-medium text-indigo-600 hover:text-indigo-800">{{ t.ticket_number }}</Link>
                            </td>
                            <td class="px-6 py-3"><StatusBadge :label="ticketStatusLabels[t.status] || t.status" :color="ticketStatusColors[t.status] || 'gray'" /></td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ t.assignee?.name || '—' }}</td>
                            <td class="px-6 py-3 text-sm text-gray-500">{{ fmtDate(t.opened_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
