<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({ invoices: Object, filters: Object, statuses: Array });

const search = ref(props.filters.search || '');
const statusFilter = ref(props.filters.status || '');

const columns = [
    { key: 'invoice_number', label: 'N° Facture' },
    { key: 'client', label: 'Client' },
    { key: 'status', label: 'Statut' },
    { key: 'total_ttc', label: 'Total TTC' },
    { key: 'paid', label: 'Payé' },
    { key: 'net_amount', label: 'Net à percevoir' },
    { key: 'due_at', label: 'Échéance' },
];

let timeout = null;
watch([search, statusFilter], () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('invoices.index'), {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
        }, { preserveState: true, replace: true });
    }, 300);
});

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v || 0); }
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('fr-FR') : '—'; }
</script>

<template>
    <Head title="Factures" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Factures</h1></template>

        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 gap-3">
                    <input v-model="search" type="text" placeholder="Rechercher..." class="w-full max-w-xs rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <select v-model="statusFilter" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Tous les statuts</option>
                        <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                    </select>
                </div>
                <Link :href="route('invoices.create')"><PrimaryButton>Nouvelle facture</PrimaryButton></Link>
            </div>

            <DataTable :columns="columns" :rows="invoices.data" @row-click="row => router.visit(route('invoices.show', row.id))">
                <template #cell-invoice_number="{ row }">
                    <Link :href="route('invoices.show', row.id)" class="font-medium text-indigo-600 hover:text-indigo-800">{{ row.invoice_number }}</Link>
                </template>
                <template #cell-client="{ row }">{{ row.client?.raison_sociale }}</template>
                <template #cell-status="{ row }">
                    <StatusBadge :label="statuses.find(s => s.value === row.status)?.label || row.status" :color="statuses.find(s => s.value === row.status)?.color || 'gray'" />
                </template>
                <template #cell-total_ttc="{ row }">{{ fmt(row.total_ttc) }}</template>
                <template #cell-paid="{ row }">{{ fmt(row.payments_sum_amount) }}</template>
                <template #cell-net_amount="{ row }">{{ fmt(row.net_amount) }}</template>
                <template #cell-due_at="{ row }">
                    <span :class="row.status === 'en_retard' ? 'text-red-600 font-medium' : ''">{{ fmtDate(row.due_at) }}</span>
                </template>
            </DataTable>

            <Pagination :links="invoices.links" />
        </div>
    </AuthenticatedLayout>
</template>
