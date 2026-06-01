<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProductForm from './Form.vue';

const props = defineProps({ categories: Array });

const form = useForm({
    name: '',
    reference: '',
    description: '',
    category: 'materiel',
    purchase_price: 0,
    selling_price: 0,
    warranty_duration_months: 6,
    stock_quantity: null,
    stock_alert_threshold: null,
    is_active: true,
});

function submit() {
    form.post(route('products.store'));
}
</script>

<template>
    <Head title="Nouveau produit" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-900">Nouveau produit</h1>
        </template>
        <div class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <ProductForm :form="form" :categories="categories" submit-label="Créer le produit" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
