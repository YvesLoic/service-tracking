<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';

const props = defineProps({ payments: Object, filters: Object, methods: Array });

const search = ref(props.filters.search || '');
const methodFilter = ref(props.filters.method || '');
const confirmingDelete = ref(null);

const columns = [
    { key: 'payment_date', label: 'Date' },
    { key: 'invoice', label: 'Facture' },
    { key: 'client', label: 'Client' },
    { key: 'method', label: 'Méthode' },
    { key: 'reference', label: 'Référence' },
    { key: 'recorder', label: 'Enregistré par' },
    { key: 'amount', label: 'Montant' },
    { key: 'actions', label: '' },
];

const methodLabels = { virement: 'Virement', cheque: 'Chèque', especes: 'Espèces', mobile_money: 'Mobile Money' };

let timeout = null;
watch([search, methodFilter], () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('payments.index'), {
            search: search.value || undefined,
            method: methodFilter.value || undefined,
        }, { preserveState: true, replace: true });
    }, 300);
});

function deletePayment() {
    if (!confirmingDelete.value) return;
    router.delete(route('payments.destroy', confirmingDelete.value), {
        onFinish: () => { confirmingDelete.value = null; },
    });
}

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v || 0); }
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('fr-FR') : '—'; }
</script>

<template>
    <Head title="Paiements" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Paiements</h1></template>

        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 gap-3">
                    <input v-model="search" type="text" placeholder="Rechercher..." class="w-full max-w-xs rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <select v-model="methodFilter" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Toutes méthodes</option>
                        <option v-for="m in methods" :key="m.value" :value="m.value">{{ m.label }}</option>
                    </select>
                </div>
                <Link :href="route('payments.create')"><PrimaryButton>Nouveau paiement</PrimaryButton></Link>
            </div>

            <DataTable :columns="columns" :rows="payments.data">
                <template #cell-payment_date="{ row }">{{ fmtDate(row.payment_date) }}</template>
                <template #cell-invoice="{ row }">
                    <Link v-if="row.invoice" :href="route('invoices.show', row.invoice.id)" class="text-indigo-600 hover:text-indigo-800 font-medium">{{ row.invoice.invoice_number }}</Link>
                </template>
                <template #cell-client="{ row }">{{ row.invoice?.client?.raison_sociale }}</template>
                <template #cell-method="{ row }">{{ methodLabels[row.method] || row.method }}</template>
                <template #cell-reference="{ row }">{{ row.reference || '—' }}</template>
                <template #cell-recorder="{ row }">{{ row.recorder?.name }}</template>
                <template #cell-amount="{ row }"><span class="font-medium text-green-700">{{ fmt(row.amount) }}</span></template>
                <template #cell-actions="{ row }">
                    <button @click.stop="confirmingDelete = row.id" class="text-gray-400 hover:text-red-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                    </button>
                </template>
            </DataTable>

            <Pagination :links="payments.links" />
        </div>

        <ConfirmModal :show="!!confirmingDelete" title="Supprimer le paiement" message="Etes-vous sur ? Le statut de la facture sera recalculé." confirm-label="Supprimer" @confirm="deletePayment" @cancel="confirmingDelete = null" />
    </AuthenticatedLayout>
</template>
