<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { ref } from 'vue';

const props = defineProps({ purchaseOrder: Object });

const statusLabels = {
    brouillon: 'Brouillon', en_attente: 'En attente de validation', valide: 'Validé',
    partiellement_facture: 'Partiellement facturé', facture: 'Entièrement facturé', annule: 'Annulé',
};
const statusColors = {
    brouillon: 'gray', en_attente: 'yellow', valide: 'blue',
    partiellement_facture: 'indigo', facture: 'green', annule: 'red',
};
const invoiceStatusLabels = {
    brouillon: 'Brouillon', emise: 'Émise', partiellement_payee: 'Part. payée',
    payee: 'Payée', en_retard: 'En retard', annulee: 'Annulée',
};
const invoiceStatusColors = {
    brouillon: 'gray', emise: 'blue', partiellement_payee: 'yellow',
    payee: 'green', en_retard: 'red', annulee: 'red',
};

const confirmingCancel = ref(false);

function formatCurrency(v) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(v || 0);
}
function formatDate(d) {
    if (!d) return '—';
    return new Date(d).toLocaleDateString('fr-FR');
}

const po = props.purchaseOrder;
const canEdit = ['brouillon', 'en_attente'].includes(po.status);
const canSubmit = po.status === 'brouillon';
const canValidate = po.status === 'en_attente';
const canCancel = !['facture', 'annule'].includes(po.status);

function submitPO() { router.post(route('purchase-orders.submit', po.id)); }
function validatePO() { router.post(route('purchase-orders.validate', po.id)); }
function cancelPO() { router.post(route('purchase-orders.cancel', po.id), {}, { onFinish: () => { confirmingCancel.value = false; } }); }
</script>

<template>
    <Head :title="purchaseOrder.reference" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <h1 class="text-xl font-semibold text-gray-900">{{ po.reference }}</h1>
                    <StatusBadge :label="statusLabels[po.status]" :color="statusColors[po.status]" />
                </div>
                <div class="flex gap-2">
                    <a :href="route('purchase-orders.pdf', po.id)"><SecondaryButton>Télécharger PDF</SecondaryButton></a>
                    <SecondaryButton @click="router.post(route('purchase-orders.send-email', po.id))">Envoyer par email</SecondaryButton>
                    <Link v-if="canEdit" :href="route('purchase-orders.edit', po.id)">
                        <SecondaryButton>Modifier</SecondaryButton>
                    </Link>
                    <PrimaryButton v-if="canSubmit" @click="submitPO">Soumettre</PrimaryButton>
                    <PrimaryButton v-if="canValidate" @click="validatePO">Valider</PrimaryButton>
                    <DangerButton v-if="canCancel" @click="confirmingCancel = true">Annuler</DangerButton>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Info -->
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Client</h2>
                    <p class="font-medium text-gray-900">{{ po.client?.raison_sociale }}</p>
                    <p v-if="po.client?.email" class="text-sm text-gray-600">{{ po.client.email }}</p>
                    <p v-if="po.client?.telephone" class="text-sm text-gray-600">{{ po.client.telephone }}</p>
                </div>
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Détails</h2>
                    <dl class="space-y-1 text-sm">
                        <div class="flex justify-between"><dt class="text-gray-500">Créé par</dt><dd>{{ po.creator?.name }}</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-500">Date de création</dt><dd>{{ formatDate(po.created_at) }}</dd></div>
                        <div v-if="po.validator" class="flex justify-between"><dt class="text-gray-500">Validé par</dt><dd>{{ po.validator.name }}</dd></div>
                        <div v-if="po.validated_at" class="flex justify-between"><dt class="text-gray-500">Date validation</dt><dd>{{ formatDate(po.validated_at) }}</dd></div>
                    </dl>
                </div>
            </div>

            <!-- Items -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Lignes de commande</h2>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Produit</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Désignation</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Qté</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Prix unit.</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="item in po.items" :key="item.id">
                            <td class="px-6 py-3 text-sm font-mono text-gray-500">{{ item.product?.reference }}</td>
                            <td class="px-6 py-3 text-sm text-gray-900">{{ item.designation }}</td>
                            <td class="px-6 py-3 text-right text-sm text-gray-700">{{ item.quantity }}</td>
                            <td class="px-6 py-3 text-right text-sm text-gray-700">{{ formatCurrency(item.unit_price) }}</td>
                            <td class="px-6 py-3 text-right text-sm font-medium text-gray-900">{{ formatCurrency(item.total_price) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="border-t border-gray-200 bg-gray-50">
                        <tr><td colspan="4" class="px-6 py-2 text-right text-sm text-gray-500">Total HT</td><td class="px-6 py-2 text-right text-sm font-medium">{{ formatCurrency(po.total_ht) }}</td></tr>
                        <tr><td colspan="4" class="px-6 py-2 text-right text-sm text-gray-500">TVA (19,25%)</td><td class="px-6 py-2 text-right text-sm font-medium">{{ formatCurrency(po.total_tva) }}</td></tr>
                        <tr><td colspan="4" class="px-6 py-2 text-right text-sm font-semibold text-gray-900">Total TTC</td><td class="px-6 py-2 text-right text-sm font-bold text-gray-900">{{ formatCurrency(po.total_ttc) }}</td></tr>
                    </tfoot>
                </table>
            </div>

            <!-- Notes -->
            <div v-if="po.notes" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-2">Notes</h2>
                <p class="whitespace-pre-line text-sm text-gray-700">{{ po.notes }}</p>
            </div>

            <!-- Factures liées -->
            <div v-if="po.invoices?.length" class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Factures liées</h2>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">N° Facture</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Statut</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total TTC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="inv in po.invoices" :key="inv.id">
                            <td class="px-6 py-3 text-sm font-medium text-indigo-600">{{ inv.invoice_number }}</td>
                            <td class="px-6 py-3"><StatusBadge :label="invoiceStatusLabels[inv.status] || inv.status" :color="invoiceStatusColors[inv.status] || 'gray'" /></td>
                            <td class="px-6 py-3 text-right text-sm font-medium">{{ formatCurrency(inv.total_ttc) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <ConfirmModal
            :show="confirmingCancel"
            title="Annuler le bon de commande"
            message="Etes-vous sur de vouloir annuler ce bon de commande ?"
            confirm-label="Annuler le BC"
            @confirm="cancelPO"
            @cancel="confirmingCancel = false"
        />
    </AuthenticatedLayout>
</template>
