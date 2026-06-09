<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const user = computed(() => usePage().props.auth.user);
</script>

<template>
    <Head title="Tableau de bord" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-bold text-gray-900">Tableau de bord</h1>
        </template>

        <!-- Welcome -->
        <div class="mb-6 rounded-xl border border-indigo-100 bg-gradient-to-r from-indigo-50 to-white p-6">
            <h2 class="text-lg font-semibold text-gray-900">
                Bienvenue, {{ user?.name }}
            </h2>
            <p class="mt-1 text-sm text-gray-600">
                Voici un apercu de votre activite. Les modules seront progressivement actives.
            </p>
        </div>

        <!-- KPI Cards placeholder -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
                title="Chiffre d'affaires"
                value="0 FCFA"
                color="indigo"
                icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
            />
            <StatCard
                title="Factures impayees"
                value="0"
                color="red"
                icon="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"
            />
            <StatCard
                title="Tickets SAV ouverts"
                value="0"
                color="yellow"
                icon="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"
            />
            <StatCard
                title="Marge moyenne"
                value="0%"
                color="green"
                icon="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"
            />
        </div>
    </AuthenticatedLayout>
</template>
