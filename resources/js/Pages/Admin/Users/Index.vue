<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({ users: Object, filters: Object, roles: Array });

const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || '');

const columns = [
    { key: 'name', label: 'Nom' },
    { key: 'email', label: 'Email' },
    { key: 'role', label: 'Role' },
    { key: 'is_active', label: 'Statut' },
    { key: 'stats', label: 'Activite' },
    { key: 'actions', label: '' },
];

const roleColors = { admin: 'indigo', gestionnaire: 'blue', technicien: 'yellow' };

let timeout = null;
watch([search, roleFilter], () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('admin.users.index'), {
            search: search.value || undefined,
            role: roleFilter.value || undefined,
        }, { preserveState: true, replace: true });
    }, 300);
});
</script>

<template>
    <Head title="Utilisateurs" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Gestion des utilisateurs</h1></template>

        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 gap-3">
                    <input v-model="search" type="text" placeholder="Rechercher..." class="w-full max-w-xs rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <select v-model="roleFilter" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Tous les roles</option>
                        <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                    </select>
                </div>
                <Link :href="route('admin.users.create')"><PrimaryButton>Nouvel utilisateur</PrimaryButton></Link>
            </div>

            <DataTable :columns="columns" :rows="users.data" @row-click="row => router.visit(route('admin.users.edit', row.id))">
                <template #cell-name="{ row }">
                    <div class="flex items-center gap-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">{{ row.name?.charAt(0).toUpperCase() }}</div>
                        <span class="font-medium text-gray-900">{{ row.name }}</span>
                    </div>
                </template>
                <template #cell-email="{ row }"><span class="text-sm text-gray-600">{{ row.email }}</span></template>
                <template #cell-role="{ row }">
                    <StatusBadge :label="roles.find(r => r.value === row.role)?.label || row.role" :color="roleColors[row.role] || 'gray'" />
                </template>
                <template #cell-is_active="{ row }">
                    <StatusBadge :label="row.is_active ? 'Actif' : 'Inactif'" :color="row.is_active ? 'green' : 'red'" />
                </template>
                <template #cell-stats="{ row }">
                    <div class="text-xs text-gray-500">
                        <span v-if="row.assigned_tickets_count">{{ row.assigned_tickets_count }} tickets</span>
                        <span v-if="row.created_invoices_count"> {{ row.created_invoices_count }} factures</span>
                        <span v-if="row.purchase_orders_count"> {{ row.purchase_orders_count }} BC</span>
                        <span v-if="!row.assigned_tickets_count && !row.created_invoices_count && !row.purchase_orders_count">—</span>
                    </div>
                </template>
                <template #cell-actions="{ row }">
                    <div class="flex items-center gap-2">
                        <Link :href="route('admin.users.edit', row.id)" class="text-gray-400 hover:text-indigo-600">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" /></svg>
                        </Link>
                        <button @click="router.post(route('admin.users.toggle-active', row.id))" class="text-gray-400 hover:text-yellow-600" :title="row.is_active ? 'Desactiver' : 'Activer'">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path v-if="row.is_active" stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                <path v-else stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </button>
                    </div>
                </template>
            </DataTable>

            <Pagination :links="users.links" />
        </div>
    </AuthenticatedLayout>
</template>
