<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { computed } from 'vue';

const props = defineProps({ status: Number });

const page = usePage();
const isAuth = computed(() => !!page.props.auth?.user);

const titles = {
    403: 'Accès refusé',
    404: 'Page introuvable',
    500: 'Erreur serveur',
    503: 'Service indisponible',
};

const descriptions = {
    403: 'Vous n\'avez pas les permissions nécessaires pour accéder à cette page.',
    404: 'La page que vous recherchez n\'existe pas ou a été déplacée.',
    500: 'Une erreur interne est survenue. Veuillez réessayer plus tard.',
    503: 'Le service est temporairement indisponible. Veuillez réessayer dans quelques instants.',
};

const icons = {
    403: 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
    404: 'M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z',
    500: 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
    503: 'M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l5.653-4.655m5.724-3.724a2.548 2.548 0 013.586 3.586L12.44 18.1',
};

function goBack() {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        window.location.href = route('dashboard');
    }
}

const title = computed(() => titles[props.status] || 'Erreur');
const description = computed(() => descriptions[props.status] || 'Une erreur est survenue.');
const icon = computed(() => icons[props.status] || icons[500]);
</script>

<template>
    <Head :title="title" />

    <component :is="isAuth ? AuthenticatedLayout : GuestLayout">
        <div class="flex min-h-[60vh] items-center justify-center">
            <div class="text-center">
                <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full" :class="status === 403 ? 'bg-red-100' : status === 404 ? 'bg-yellow-100' : 'bg-gray-100'">
                    <svg class="h-10 w-10" :class="status === 403 ? 'text-red-600' : status === 404 ? 'text-yellow-600' : 'text-gray-600'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" :d="icon" />
                    </svg>
                </div>
                <h1 class="mt-6 text-6xl font-bold text-gray-900">{{ status }}</h1>
                <h2 class="mt-2 text-xl font-semibold text-gray-700">{{ title }}</h2>
                <p class="mt-2 text-sm text-gray-500 max-w-md mx-auto">{{ description }}</p>
                <div class="mt-8 flex items-center justify-center gap-3">
                    <Link :href="route('dashboard')" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition-colors">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" /></svg>
                        Tableau de bord
                    </Link>
                    <button @click="goBack" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                        Retour
                    </button>
                </div>
            </div>
        </div>
    </component>
</template>
