<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProductForm from './Form.vue';

const props = defineProps({ product: Object, categories: Array });

const form = useForm({
    name: props.product.name,
    reference: props.product.reference,
    description: props.product.description || '',
    category: props.product.category,
    purchase_price: props.product.purchase_price,
    selling_price: props.product.selling_price,
    warranty_duration_months: props.product.warranty_duration_months,
    stock_quantity: props.product.stock_quantity,
    stock_alert_threshold: props.product.stock_alert_threshold,
    is_active: props.product.is_active,
});

function submit() {
    form.put(route('products.update', props.product.id));
}
</script>

<template>
    <Head :title="`Modifier — ${product.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-900">Modifier — {{ product.name }}</h1>
        </template>
        <div class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <ProductForm :form="form" :categories="categories" submit-label="Mettre à jour" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
