<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PurchaseOrderForm from './Form.vue';

const props = defineProps({ clients: Array, products: Array });

const form = useForm({
    client_id: '',
    notes: '',
    items: [{ product_id: '', designation: '', quantity: 1, unit_price: 0 }],
});

function submit() {
    form.post(route('purchase-orders.store'));
}
</script>

<template>
    <Head title="Nouveau bon de commande" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-900">Nouveau bon de commande</h1>
        </template>
        <div class="mx-auto max-w-4xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <PurchaseOrderForm :form="form" :clients="clients" :products="products" submit-label="Créer le BC" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
