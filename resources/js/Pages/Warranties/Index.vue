<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({ warranties: Object, filters: Object, statuses: Array });

const search = ref(props.filters.search || '');
const statusFilter = ref(props.filters.status || '');

const columns = [
    { key: 'product', label: 'Produit' },
    { key: 'client', label: 'Client' },
    { key: 'start_date', label: 'Début' },
    { key: 'end_date', label: 'Fin' },
    { key: 'progress', label: 'Progression' },
    { key: 'days_remaining', label: 'Jours restants' },
    { key: 'status', label: 'Statut' },
    { key: 'sav_tickets_count', label: 'Tickets' },
];

let timeout = null;
watch([search, statusFilter], () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('warranties.index'), { search: search.value || undefined, status: statusFilter.value || undefined }, { preserveState: true, replace: true });
    }, 300);
});

function fmtDate(d) { return d ? new Date(d).toLocaleDateString('fr-FR') : '—'; }
</script>

<template>
    <Head title="Garanties" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Suivi des garanties</h1></template>

        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <input v-model="search" type="text" placeholder="Rechercher..." class="w-full max-w-xs rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                <select v-model="statusFilter" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Tous les statuts</option>
                    <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
            </div>

            <DataTable :columns="columns" :rows="warranties.data" @row-click="row => router.visit(route('warranties.show', row.id))">
                <template #cell-product="{ row }">
                    <div><span class="font-medium text-gray-900">{{ row.product?.name }}</span><br/><span class="text-xs text-gray-400">{{ row.product?.reference }}</span></div>
                </template>
                <template #cell-client="{ row }">{{ row.client?.raison_sociale }}</template>
                <template #cell-start_date="{ row }">{{ fmtDate(row.start_date) }}</template>
                <template #cell-end_date="{ row }">{{ fmtDate(row.end_date) }}</template>
                <template #cell-progress="{ row }">
                    <div class="w-24">
                        <div class="h-2 rounded-full bg-gray-200">
                            <div class="h-2 rounded-full transition-all" :class="row.progress >= 90 ? 'bg-red-500' : row.progress >= 70 ? 'bg-yellow-500' : 'bg-green-500'" :style="{ width: row.progress + '%' }"></div>
                        </div>
                        <span class="text-xs text-gray-500">{{ row.progress }}%</span>
                    </div>
                </template>
                <template #cell-days_remaining="{ row }">
                    <span :class="row.days_remaining <= 15 ? 'text-red-600 font-semibold' : row.days_remaining <= 30 ? 'text-yellow-600' : 'text-gray-700'">
                        {{ row.days_remaining > 0 ? `${row.days_remaining}j` : 'Expirée' }}
                    </span>
                </template>
                <template #cell-status="{ row }">
                    <StatusBadge :label="statuses.find(s => s.value === row.status)?.label || row.status" :color="statuses.find(s => s.value === row.status)?.color || 'gray'" />
                </template>
                <template #cell-sav_tickets_count="{ row }">
                    <span :class="row.sav_tickets_count > 0 ? 'text-red-600 font-medium' : 'text-gray-400'">{{ row.sav_tickets_count }}</span>
                </template>
            </DataTable>

            <Pagination :links="warranties.links" />
        </div>
    </AuthenticatedLayout>
</template>
