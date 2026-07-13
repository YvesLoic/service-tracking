<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    client: Object,
    totalInvoiced: Number,
    totalPaid: Number,
    balance: Number,
    purchaseOrders: Array,
    invoices: Array,
    payments: Array,
});

function formatCurrency(value) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(value || 0);
}

function formatDate(date) {
    if (!date) return '—';
    return new Date(date).toLocaleDateString('fr-FR');
}

const statusLabels = {
    brouillon: 'Brouillon', en_attente: 'En attente', valide: 'Validé',
    partiellement_facture: 'Part. facturé', facture: 'Facturé', annule: 'Annulé',
    emise: 'Émise', partiellement_payee: 'Part. payée', payee: 'Payée',
    en_retard: 'En retard', annulee: 'Annulée',
};
const statusColors = {
    brouillon: 'gray', en_attente: 'yellow', valide: 'blue',
    partiellement_facture: 'indigo', facture: 'green', annule: 'red',
    emise: 'blue', partiellement_payee: 'yellow', payee: 'green',
    en_retard: 'red', annulee: 'red',
};

const paymentMethodLabels = {
    virement: 'Virement', cheque: 'Chèque', especes: 'Espèces', mobile_money: 'Mobile Money',
};
</script>

<template>
    <Head :title="client.raison_sociale" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">{{ client.raison_sociale }}</h1>
                <Link :href="route('clients.edit', client.id)">
                    <SecondaryButton>Modifier</SecondaryButton>
                </Link>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Client info + Solvabilité -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Info card -->
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 lg:col-span-1">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Informations</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-gray-500">Type</dt>
                            <dd>
                                <StatusBadge
                                    :label="client.type === 'grand_compte' ? 'Grand Compte' : 'Standard'"
                                    :color="client.type === 'grand_compte' ? 'indigo' : 'gray'"
                                />
                            </dd>
                        </div>
                        <div v-if="client.contact_name">
                            <dt class="text-gray-500">Contact</dt>
                            <dd class="font-medium text-gray-900">{{ client.contact_name }}</dd>
                        </div>
                        <div v-if="client.email">
                            <dt class="text-gray-500">Email</dt>
                            <dd><a :href="'mailto:' + client.email" class="text-indigo-600 hover:underline">{{ client.email }}</a></dd>
                        </div>
                        <div v-if="client.telephone">
                            <dt class="text-gray-500">Téléphone</dt>
                            <dd class="font-medium text-gray-900">{{ client.telephone }}</dd>
                        </div>
                        <div v-if="client.adresse || client.ville">
                            <dt class="text-gray-500">Adresse</dt>
                            <dd class="text-gray-900">{{ [client.adresse, client.ville].filter(Boolean).join(', ') }}</dd>
                        </div>
                        <div v-if="client.notes">
                            <dt class="text-gray-500">Notes</dt>
                            <dd class="text-gray-700 whitespace-pre-line">{{ client.notes }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- KPIs -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-2">
                    <StatCard
                        title="Total facturé"
                        :value="formatCurrency(totalInvoiced)"
                        color="blue"
                        :icon="'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'"
                    />
                    <StatCard
                        title="Total payé"
                        :value="formatCurrency(totalPaid)"
                        color="green"
                        :icon="'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'"
                    />
                    <StatCard
                        title="Solde en cours"
                        :value="formatCurrency(balance)"
                        :color="balance > 0 ? 'red' : 'green'"
                        :icon="'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'"
                    />
                    <StatCard
                        title="Bons de commande"
                        :value="client.purchase_orders_count"
                        color="indigo"
                        :icon="'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'"
                    />
                </div>
            </div>

            <!-- Historique Bons de commande -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Derniers bons de commande</h2>
                </div>
                <div v-if="purchaseOrders.length === 0" class="px-6 py-8 text-center text-sm text-gray-500">Aucun bon de commande.</div>
                <table v-else class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Référence</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Statut</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total TTC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="po in purchaseOrders" :key="po.id" class="hover:bg-gray-50">
                            <td class="px-6 py-3 text-sm font-medium text-indigo-600">{{ po.reference }}</td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ formatDate(po.created_at) }}</td>
                            <td class="px-6 py-3"><StatusBadge :label="statusLabels[po.status] || po.status" :color="statusColors[po.status] || 'gray'" /></td>
                            <td class="px-6 py-3 text-right text-sm font-medium text-gray-900">{{ formatCurrency(po.total_ttc) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Historique Factures -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Dernières factures</h2>
                </div>
                <div v-if="invoices.length === 0" class="px-6 py-8 text-center text-sm text-gray-500">Aucune facture.</div>
                <table v-else class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">N° Facture</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Date émission</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Échéance</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Statut</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total TTC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-gray-50">
                            <td class="px-6 py-3 text-sm font-medium text-indigo-600">{{ inv.invoice_number }}</td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ formatDate(inv.issued_at) }}</td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ formatDate(inv.due_at) }}</td>
                            <td class="px-6 py-3"><StatusBadge :label="statusLabels[inv.status] || inv.status" :color="statusColors[inv.status] || 'gray'" /></td>
                            <td class="px-6 py-3 text-right text-sm font-medium text-gray-900">{{ formatCurrency(inv.total_ttc) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Historique Paiements -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Derniers paiements</h2>
                </div>
                <div v-if="payments.length === 0" class="px-6 py-8 text-center text-sm text-gray-500">Aucun paiement.</div>
                <table v-else class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Facture</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Méthode</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Référence</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="pay in payments" :key="pay.id" class="hover:bg-gray-50">
                            <td class="px-6 py-3 text-sm font-medium text-indigo-600">{{ pay.invoice_number }}</td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ formatDate(pay.payment_date) }}</td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ paymentMethodLabels[pay.method] || pay.method }}</td>
                            <td class="px-6 py-3 text-sm text-gray-500">{{ pay.reference || '—' }}</td>
                            <td class="px-6 py-3 text-right text-sm font-medium text-green-700">{{ formatCurrency(pay.amount) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
