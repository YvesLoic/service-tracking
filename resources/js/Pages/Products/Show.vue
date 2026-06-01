<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({ product: Object });

const categoryLabels = { materiel: 'Matériel', prestation: 'Prestation de service', consommable: 'Consommable' };
const categoryColors = { materiel: 'blue', prestation: 'indigo', consommable: 'yellow' };

function formatCurrency(value) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(value || 0);
}
</script>

<template>
    <Head :title="product.name" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">{{ product.name }}</h1>
                <Link :href="route('products.edit', product.id)">
                    <SecondaryButton>Modifier</SecondaryButton>
                </Link>
            </div>
        </template>

        <div class="mx-auto max-w-3xl space-y-6">
            <!-- Info card -->
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <div class="flex items-center gap-3 mb-6">
                    <span class="font-mono text-sm text-gray-500">{{ product.reference }}</span>
                    <StatusBadge :label="categoryLabels[product.category] || product.category" :color="categoryColors[product.category] || 'gray'" />
                    <StatusBadge :label="product.is_active ? 'Actif' : 'Inactif'" :color="product.is_active ? 'green' : 'gray'" />
                </div>

                <dl class="grid grid-cols-2 gap-x-8 gap-y-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-sm text-gray-500">Prix d'achat HT</dt>
                        <dd class="mt-1 text-lg font-semibold text-gray-900">{{ formatCurrency(product.purchase_price) }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Prix de vente HT</dt>
                        <dd class="mt-1 text-lg font-semibold text-gray-900">{{ formatCurrency(product.selling_price) }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Marge unitaire</dt>
                        <dd class="mt-1 text-lg font-semibold" :class="product.margin_percent >= 20 ? 'text-green-700' : product.margin_percent >= 10 ? 'text-yellow-700' : 'text-red-700'">
                            {{ formatCurrency(product.margin) }}
                            <span class="text-sm font-normal">({{ product.margin_percent }}%)</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500">Garantie</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ product.warranty_duration_months }} mois</dd>
                    </div>
                    <div v-if="product.stock_quantity !== null">
                        <dt class="text-sm text-gray-500">Stock</dt>
                        <dd class="mt-1 font-medium" :class="product.low_stock ? 'text-red-600' : 'text-gray-900'">
                            {{ product.stock_quantity }}
                            <span v-if="product.low_stock" class="text-xs text-red-500 ml-1">Stock bas !</span>
                        </dd>
                    </div>
                    <div v-if="product.stock_alert_threshold !== null">
                        <dt class="text-sm text-gray-500">Seuil d'alerte</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ product.stock_alert_threshold }}</dd>
                    </div>
                </dl>

                <div v-if="product.description" class="mt-6 border-t pt-4">
                    <dt class="text-sm text-gray-500">Description</dt>
                    <dd class="mt-1 whitespace-pre-line text-gray-700">{{ product.description }}</dd>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
