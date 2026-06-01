<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PurchaseOrderForm from './Form.vue';

const props = defineProps({ purchaseOrder: Object, clients: Array, products: Array });

const form = useForm({
    client_id: props.purchaseOrder.client_id,
    notes: props.purchaseOrder.notes || '',
    items: props.purchaseOrder.items.map(item => ({
        product_id: item.product_id,
        designation: item.designation,
        quantity: item.quantity,
        unit_price: parseFloat(item.unit_price),
    })),
});

function submit() {
    form.put(route('purchase-orders.update', props.purchaseOrder.id));
}
</script>

<template>
    <Head :title="`Modifier — ${purchaseOrder.reference}`" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-900">Modifier — {{ purchaseOrder.reference }}</h1>
        </template>
        <div class="mx-auto max-w-4xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <PurchaseOrderForm :form="form" :clients="clients" :products="products" submit-label="Mettre à jour" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
