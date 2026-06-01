<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ClientForm from './Form.vue';

const props = defineProps({
    clientTypes: Array,
});

const form = useForm({
    raison_sociale: '',
    type: 'standard',
    adresse: '',
    ville: '',
    email: '',
    telephone: '',
    contact_name: '',
    notes: '',
});

function submit() {
    form.post(route('clients.store'));
}
</script>

<template>
    <Head title="Nouveau client" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold text-gray-900">Nouveau client</h1>
        </template>

        <div class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <ClientForm :form="form" :client-types="clientTypes" submit-label="Créer le client" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
