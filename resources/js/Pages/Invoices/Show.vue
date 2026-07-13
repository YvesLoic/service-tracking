<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';

const props = defineProps({ invoice: Object });
const inv = props.invoice;

const statusLabels = { brouillon: 'Brouillon', emise: 'Émise', partiellement_payee: 'Part. payée', payee: 'Payée', en_retard: 'En retard', annulee: 'Annulée' };
const statusColors = { brouillon: 'gray', emise: 'blue', partiellement_payee: 'yellow', payee: 'green', en_retard: 'red', annulee: 'red' };
const paymentLabels = { virement: 'Virement', cheque: 'Chèque', especes: 'Espèces', mobile_money: 'Mobile Money' };

const confirmingCancel = ref(false);
const canEmit = inv.status === 'brouillon';
const canCancel = !['payee', 'annulee'].includes(inv.status);

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(v || 0); }
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('fr-FR') : '—'; }

function emitInvoice() { router.post(route('invoices.emit', inv.id)); }
function cancelInvoice() { router.post(route('invoices.cancel', inv.id), {}, { onFinish: () => { confirmingCancel.value = false; } }); }
</script>

<template>
    <Head :title="invoice.invoice_number" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <h1 class="text-xl font-semibold text-gray-900">{{ inv.invoice_number }}</h1>
                    <StatusBadge :label="statusLabels[inv.status]" :color="statusColors[inv.status]" />
                </div>
                <div class="flex gap-2">
                    <a :href="route('invoices.pdf', inv.id)"><SecondaryButton>Télécharger PDF</SecondaryButton></a>
                    <SecondaryButton @click="router.post(route('invoices.send-email', inv.id))">Envoyer par email</SecondaryButton>
                    <PrimaryButton v-if="canEmit" @click="emitInvoice">Émettre</PrimaryButton>
                    <DangerButton v-if="canCancel" @click="confirmingCancel = true">Annuler</DangerButton>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Info cards -->
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-xs font-semibold uppercase text-gray-500 mb-2">Client</h3>
                    <p class="font-medium text-gray-900">{{ inv.client?.raison_sociale }}</p>
                    <p v-if="inv.client?.email" class="text-sm text-gray-600">{{ inv.client.email }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-xs font-semibold uppercase text-gray-500 mb-2">Dates</h3>
                    <p class="text-sm"><span class="text-gray-500">Émission :</span> {{ fmtDate(inv.issued_at) }}</p>
                    <p class="text-sm"><span class="text-gray-500">Échéance :</span> {{ fmtDate(inv.due_at) }}</p>
                    <p v-if="inv.purchase_order" class="text-sm mt-1"><span class="text-gray-500">BC :</span> <span class="text-indigo-600 font-medium">{{ inv.purchase_order.reference }}</span></p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-xs font-semibold uppercase text-gray-500 mb-2">Paiement</h3>
                    <p class="text-sm"><span class="text-gray-500">Payé :</span> <span class="font-medium text-green-700">{{ fmt(inv.total_paid) }}</span></p>
                    <p class="text-sm"><span class="text-gray-500">Reste :</span> <span class="font-medium" :class="inv.remaining > 0 ? 'text-red-600' : 'text-green-700'">{{ fmt(inv.remaining) }}</span></p>
                </div>
            </div>

            <!-- Items -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Lignes de facture</h2>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Désignation</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Qté</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Prix unit.</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total HT</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="item in inv.items" :key="item.id">
                            <td class="px-6 py-3 text-sm text-gray-900">{{ item.designation }} <span v-if="item.product" class="text-xs text-gray-400 ml-1">{{ item.product.reference }}</span></td>
                            <td class="px-6 py-3 text-right text-sm">{{ item.quantity }}</td>
                            <td class="px-6 py-3 text-right text-sm">{{ fmt(item.unit_price) }}</td>
                            <td class="px-6 py-3 text-right text-sm font-medium">{{ fmt(item.total_price) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="border-t border-gray-200 bg-gray-50">
                        <tr><td colspan="3" class="px-6 py-2 text-right text-sm text-gray-500">Total HT</td><td class="px-6 py-2 text-right text-sm font-medium">{{ fmt(inv.total_ht) }}</td></tr>
                        <tr><td colspan="3" class="px-6 py-2 text-right text-sm text-gray-500">TVA (19,25%)</td><td class="px-6 py-2 text-right text-sm font-medium">{{ fmt(inv.total_tva) }}</td></tr>
                        <tr><td colspan="3" class="px-6 py-2 text-right text-sm font-semibold">Total TTC</td><td class="px-6 py-2 text-right text-sm font-bold">{{ fmt(inv.total_ttc) }}</td></tr>
                        <tr class="text-red-600"><td colspan="3" class="px-6 py-2 text-right text-sm">IR ({{ inv.ir_rate }}%)</td><td class="px-6 py-2 text-right text-sm font-medium">- {{ fmt(inv.ir_amount) }}</td></tr>
                        <tr class="bg-green-50 text-green-800"><td colspan="3" class="px-6 py-2 text-right text-sm font-semibold">Net à percevoir</td><td class="px-6 py-2 text-right text-sm font-bold">{{ fmt(inv.net_amount) }}</td></tr>
                    </tfoot>
                </table>
            </div>

            <!-- Payments history -->
            <div v-if="inv.payments?.length" class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Paiements</h2>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Méthode</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Référence</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Par</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="p in inv.payments" :key="p.id">
                            <td class="px-6 py-3 text-sm">{{ fmtDate(p.payment_date) }}</td>
                            <td class="px-6 py-3 text-sm">{{ paymentLabels[p.method] || p.method }}</td>
                            <td class="px-6 py-3 text-sm text-gray-500">{{ p.reference || '—' }}</td>
                            <td class="px-6 py-3 text-sm">{{ p.recorder?.name }}</td>
                            <td class="px-6 py-3 text-right text-sm font-medium text-green-700">{{ fmt(p.amount) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Notes -->
            <div v-if="inv.notes" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-2">Notes</h2>
                <p class="whitespace-pre-line text-sm text-gray-700">{{ inv.notes }}</p>
            </div>
        </div>

        <ConfirmModal :show="confirmingCancel" title="Annuler la facture" message="Etes-vous sur de vouloir annuler cette facture ?" confirm-label="Annuler la facture" @confirm="cancelInvoice" @cancel="confirmingCancel = false" />
    </AuthenticatedLayout>
</template>
