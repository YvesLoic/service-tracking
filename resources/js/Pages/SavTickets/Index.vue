<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({ tickets: Object, filters: Object, statuses: Array, priorities: Array });

const search = ref(props.filters.search || '');
const statusFilter = ref(props.filters.status || '');
const priorityFilter = ref(props.filters.priority || '');

const columns = [
    { key: 'ticket_number', label: 'N° Ticket' },
    { key: 'client', label: 'Client' },
    { key: 'product', label: 'Produit' },
    { key: 'priority', label: 'Priorité' },
    { key: 'status', label: 'Statut' },
    { key: 'warranty', label: 'Garantie' },
    { key: 'assignee', label: 'Technicien' },
    { key: 'opened_at', label: 'Ouvert le' },
];

let timeout = null;
watch([search, statusFilter, priorityFilter], () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('sav-tickets.index'), {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
            priority: priorityFilter.value || undefined,
        }, { preserveState: true, replace: true });
    }, 300);
});

function fmtDate(d) { return d ? new Date(d).toLocaleDateString('fr-FR') : '—'; }
</script>

<template>
    <Head title="Tickets SAV" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Tickets SAV</h1></template>

        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 flex-wrap gap-3">
                    <input v-model="search" type="text" placeholder="Rechercher..." class="w-full max-w-xs rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <select v-model="statusFilter" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Tous statuts</option>
                        <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                    </select>
                    <select v-model="priorityFilter" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Toutes priorités</option>
                        <option v-for="p in priorities" :key="p.value" :value="p.value">{{ p.label }}</option>
                    </select>
                </div>
                <Link :href="route('sav-tickets.create')"><PrimaryButton>Nouveau ticket</PrimaryButton></Link>
            </div>

            <DataTable :columns="columns" :rows="tickets.data" @row-click="row => router.visit(route('sav-tickets.show', row.id))">
                <template #cell-ticket_number="{ row }">
                    <Link :href="route('sav-tickets.show', row.id)" class="font-medium text-indigo-600 hover:text-indigo-800">{{ row.ticket_number }}</Link>
                </template>
                <template #cell-client="{ row }">{{ row.client?.raison_sociale }}</template>
                <template #cell-product="{ row }">{{ row.product?.name }}</template>
                <template #cell-priority="{ row }">
                    <StatusBadge :label="priorities.find(p => p.value === row.priority)?.label || row.priority" :color="priorities.find(p => p.value === row.priority)?.color || 'gray'" />
                </template>
                <template #cell-status="{ row }">
                    <StatusBadge :label="statuses.find(s => s.value === row.status)?.label || row.status" :color="statuses.find(s => s.value === row.status)?.color || 'gray'" />
                </template>
                <template #cell-warranty="{ row }">
                    <StatusBadge :label="row.is_under_warranty ? 'Sous garantie' : 'Hors garantie'" :color="row.is_under_warranty ? 'green' : 'gray'" />
                </template>
                <template #cell-assignee="{ row }">{{ row.assignee?.name || '—' }}</template>
                <template #cell-opened_at="{ row }">{{ fmtDate(row.opened_at) }}</template>
            </DataTable>

            <Pagination :links="tickets.links" />
        </div>
    </AuthenticatedLayout>
</template>
