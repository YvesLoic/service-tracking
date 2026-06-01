<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ClientForm from './Form.vue';

const props = defineProps({
    client: Object,
    clientTypes: Array,
});

const form = useForm({
    raison_sociale: props.client.raison_sociale,
    type: props.client.type,
    adresse: props.client.adresse || '',
    ville: props.client.ville || '',
    email: props.client.email || '',
    telephone: props.client.telephone || '',
    contact_name: props.client.contact_name || '',
    notes: props.client.notes || '',
});

function submit() {
    form.put(route('clients.update', props.client.id));
}
</script>

<template>
    <Head :title="`Modifier — ${client.raison_sociale}`" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-900">Modifier — {{ client.raison_sociale }}</h1>
        </template>

        <div class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <ClientForm :form="form" :client-types="clientTypes" submit-label="Mettre à jour" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
