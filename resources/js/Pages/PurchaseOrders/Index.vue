<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    purchaseOrders: Object,
    filters: Object,
    statuses: Array,
});

const search = ref(props.filters.search || '');
const statusFilter = ref(props.filters.status || '');

const columns = [
    { key: 'reference', label: 'Référence' },
    { key: 'client', label: 'Client' },
    { key: 'status', label: 'Statut' },
    { key: 'total_ttc', label: 'Total TTC' },
    { key: 'created_by', label: 'Créé par' },
    { key: 'created_at', label: 'Date' },
];

let searchTimeout = null;
watch([search, statusFilter], () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(route('purchase-orders.index'), {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
        }, { preserveState: true, replace: true });
    }, 300);
});

function formatCurrency(value) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(value || 0);
}
function formatDate(date) {
    if (!date) return '—';
    return new Date(date).toLocaleDateString('fr-FR');
}
</script>

<template>
    <Head title="Bons de commande" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-900">Bons de commande</h1>
        </template>

        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 gap-3">
                    <input v-model="search" type="text" placeholder="Rechercher..." class="w-full max-w-xs rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <select v-model="statusFilter" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Tous les statuts</option>
                        <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                    </select>
                </div>
                <Link :href="route('purchase-orders.create')">
                    <PrimaryButton>Nouveau BC</PrimaryButton>
                </Link>
            </div>

            <DataTable :columns="columns" :rows="purchaseOrders.data" @row-click="row => router.visit(route('purchase-orders.show', row.id))">
                <template #cell-reference="{ row }">
                    <Link :href="route('purchase-orders.show', row.id)" class="font-medium text-indigo-600 hover:text-indigo-800">{{ row.reference }}</Link>
                </template>
                <template #cell-client="{ row }">{{ row.client?.raison_sociale }}</template>
                <template #cell-status="{ row }">
                    <StatusBadge
                        :label="statuses.find(s => s.value === row.status)?.label || row.status"
                        :color="statuses.find(s => s.value === row.status)?.color || 'gray'"
                    />
                </template>
                <template #cell-total_ttc="{ row }">{{ formatCurrency(row.total_ttc) }}</template>
                <template #cell-created_by="{ row }">{{ row.creator?.name }}</template>
                <template #cell-created_at="{ row }">{{ formatDate(row.created_at) }}</template>
            </DataTable>

            <Pagination :links="purchaseOrders.links" />
        </div>
    </AuthenticatedLayout>
</template>
