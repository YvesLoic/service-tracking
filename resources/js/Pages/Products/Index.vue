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
    products: Object,
    filters: Object,
    categories: Array,
});

const search = ref(props.filters.search || '');
const categoryFilter = ref(props.filters.category || '');
const lowStockFilter = ref(props.filters.low_stock || false);
const confirmingDelete = ref(null);

const columns = [
    { key: 'reference', label: 'Référence' },
    { key: 'name', label: 'Nom' },
    { key: 'category', label: 'Catégorie' },
    { key: 'purchase_price', label: 'Prix achat' },
    { key: 'selling_price', label: 'Prix vente' },
    { key: 'margin', label: 'Marge' },
    { key: 'stock', label: 'Stock' },
    { key: 'is_active', label: 'Statut' },
    { key: 'actions', label: '' },
];

const categoryLabels = { materiel: 'Matériel', prestation: 'Prestation', consommable: 'Consommable' };
const categoryColors = { materiel: 'blue', prestation: 'indigo', consommable: 'yellow' };

let searchTimeout = null;
watch([search, categoryFilter, lowStockFilter], () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(route('products.index'), {
            search: search.value || undefined,
            category: categoryFilter.value || undefined,
            low_stock: lowStockFilter.value || undefined,
        }, { preserveState: true, replace: true });
    }, 300);
});

function deleteProduct() {
    if (!confirmingDelete.value) return;
    router.delete(route('products.destroy', confirmingDelete.value), {
        onFinish: () => { confirmingDelete.value = null; },
    });
}

function formatCurrency(value) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(value || 0);
}
</script>

<template>
    <Head title="Produits" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-900">Produits & Prestations</h1>
        </template>

        <div class="space-y-4">
            <!-- Toolbar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 flex-wrap gap-3">
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Rechercher..."
                        class="w-full max-w-xs rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <select
                        v-model="categoryFilter"
                        class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">Toutes catégories</option>
                        <option v-for="c in categories" :key="c.value" :value="c.value">{{ c.label }}</option>
                    </select>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" v-model="lowStockFilter" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                        Stock bas
                    </label>
                </div>
                <Link :href="route('products.create')">
                    <PrimaryButton>Nouveau produit</PrimaryButton>
                </Link>
            </div>

            <!-- Table -->
            <DataTable :columns="columns" :rows="products.data" @row-click="row => router.visit(route('products.show', row.id))">
                <template #cell-reference="{ row }">
                    <span class="font-mono text-xs text-gray-500">{{ row.reference }}</span>
                </template>

                <template #cell-name="{ row }">
                    <Link :href="route('products.show', row.id)" class="font-medium text-indigo-600 hover:text-indigo-800">
                        {{ row.name }}
                    </Link>
                </template>

                <template #cell-category="{ row }">
                    <StatusBadge :label="categoryLabels[row.category] || row.category" :color="categoryColors[row.category] || 'gray'" />
                </template>

                <template #cell-purchase_price="{ row }">
                    {{ formatCurrency(row.purchase_price) }}
                </template>

                <template #cell-selling_price="{ row }">
                    {{ formatCurrency(row.selling_price) }}
                </template>

                <template #cell-margin="{ row }">
                    <div>
                        <span class="font-medium" :class="row.margin_percent >= 20 ? 'text-green-700' : row.margin_percent >= 10 ? 'text-yellow-700' : 'text-red-700'">
                            {{ formatCurrency(row.margin) }}
                        </span>
                        <span class="ml-1 text-xs text-gray-500">({{ row.margin_percent }}%)</span>
                    </div>
                </template>

                <template #cell-stock="{ row }">
                    <template v-if="row.stock_quantity !== null">
                        <span :class="row.low_stock ? 'font-semibold text-red-600' : 'text-gray-700'">
                            {{ row.stock_quantity }}
                        </span>
                        <span v-if="row.low_stock" class="ml-1 text-xs text-red-500">Bas</span>
                    </template>
                    <span v-else class="text-gray-400">—</span>
                </template>

                <template #cell-is_active="{ row }">
                    <StatusBadge :label="row.is_active ? 'Actif' : 'Inactif'" :color="row.is_active ? 'green' : 'gray'" />
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center gap-2" @click.stop>
                        <Link :href="route('products.edit', row.id)" class="text-gray-400 hover:text-indigo-600">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" /></svg>
                        </Link>
                        <button @click="confirmingDelete = row.id" class="text-gray-400 hover:text-red-600">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                        </button>
                    </div>
                </template>
            </DataTable>

            <Pagination :links="products.links" />
        </div>

        <ConfirmModal
            :show="!!confirmingDelete"
            title="Supprimer le produit"
            message="Etes-vous sur de vouloir supprimer ce produit ? Cette action est irréversible."
            confirm-label="Supprimer"
            @confirm="deleteProduct"
            @cancel="confirmingDelete = null"
        />
    </AuthenticatedLayout>
</template>
