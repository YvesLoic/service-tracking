<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';

const props = defineProps({
    clients: Object,
    filters: Object,
    clientTypes: Array,
});

const search = ref(props.filters.search || '');
const typeFilter = ref(props.filters.type || '');
const confirmingDelete = ref(null);

const columns = [
    { key: 'raison_sociale', label: 'Raison sociale' },
    { key: 'type', label: 'Type' },
    { key: 'ville', label: 'Ville' },
    { key: 'email', label: 'Email' },
    { key: 'telephone', label: 'Téléphone' },
    { key: 'invoices_count', label: 'Factures' },
    { key: 'solvabilite', label: 'Solvabilité' },
    { key: 'actions', label: '' },
];

let searchTimeout = null;
watch([search, typeFilter], () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(route('clients.index'), {
            search: search.value || undefined,
            type: typeFilter.value || undefined,
        }, { preserveState: true, replace: true });
    }, 300);
});

function deleteClient() {
    if (!confirmingDelete.value) return;
    router.delete(route('clients.destroy', confirmingDelete.value), {
        onFinish: () => { confirmingDelete.value = null; },
    });
}

function formatCurrency(value) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(value || 0);
}
</script>

<template>
    <Head title="Clients" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-900">Clients</h1>
        </template>

        <div class="space-y-4">
            <!-- Toolbar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 gap-3">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Rechercher un client..."
                        class="w-full max-w-xs rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <select
                        v-model="typeFilter"
                        class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">Tous les types</option>
                        <option v-for="t in clientTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                    </select>
                </div>
                <Link :href="route('clients.create')">
                    <PrimaryButton>Nouveau client</PrimaryButton>
                </Link>
            </div>

            <!-- Table -->
            <DataTable :columns="columns" :rows="clients.data" @row-click="row => router.visit(route('clients.show', row.id))">
                <template #cell-raison_sociale="{ row }">
                    <Link :href="route('clients.show', row.id)" class="font-medium text-indigo-600 hover:text-indigo-800">
                        {{ row.raison_sociale }}
                    </Link>
                </template>

                <template #cell-type="{ row }">
                    <StatusBadge
                        :label="row.type === 'grand_compte' ? 'Grand Compte' : 'Standard'"
                        :color="row.type === 'grand_compte' ? 'indigo' : 'gray'"
                    />
                </template>

                <template #cell-solvabilite="{ row }">
                    <div class="text-xs">
                        <span class="text-gray-500">Facturé:</span> {{ formatCurrency(row.invoices_sum_total_ttc) }}<br/>
                        <span :class="(row.invoices_sum_total_ttc || 0) - (row.payments_sum_amount || 0) > 0 ? 'text-red-600 font-medium' : 'text-green-600 font-medium'">
                            Solde: {{ formatCurrency((row.invoices_sum_total_ttc || 0) - (row.payments_sum_amount || 0)) }}
                        </span>
                    </div>
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center gap-2" @click.stop>
                        <Link :href="route('clients.edit', row.id)" class="text-gray-400 hover:text-indigo-600">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" /></svg>
                        </Link>
                        <button @click="confirmingDelete = row.id" class="text-gray-400 hover:text-red-600">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                        </button>
                    </div>
                </template>
            </DataTable>

            <Pagination :links="clients.links" />
        </div>

        <ConfirmModal
            :show="!!confirmingDelete"
            title="Supprimer le client"
            message="Etes-vous sur de vouloir supprimer ce client ? Cette action est irréversible."
            confirm-label="Supprimer"
            @confirm="deleteClient"
            @cancel="confirmingDelete = null"
        />
    </AuthenticatedLayout>
</template>
