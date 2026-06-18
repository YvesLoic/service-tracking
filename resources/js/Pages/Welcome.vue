<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: { type: Boolean },
    canRegister: { type: Boolean },
});

const features = [
    {
        title: 'Gestion des clients',
        description: 'Suivi complet de vos clients, historique des transactions et indicateur de solvabilite.',
        icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
    },
    {
        title: 'Facturation & Paiements',
        description: 'Emission de factures, calcul automatique IR 5,5%, suivi des paiements partiels et complets.',
        icon: 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
    },
    {
        title: 'Garanties & SAV',
        description: 'Gestion des garanties, tickets SAV avec SLA, suivi des interventions et escalade automatique.',
        icon: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
    },
    {
        title: 'Tableaux de bord',
        description: 'KPIs en temps reel, reporting rentabilite, suivi encaissements et rapports direction.',
        icon: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
    },
];
</script>

<template>
    <Head title="MDA SERVICES - Service Tracking" />

    <div class="min-h-screen bg-gradient-to-br from-slate-50 to-blue-50">
        <!-- Navbar -->
        <nav class="border-b border-slate-200 bg-white/80 backdrop-blur-sm">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white">
                        MDA
                    </div>
                    <div>
                        <div class="text-lg font-bold text-slate-800">MDA SERVICES</div>
                        <div class="text-xs text-slate-500">Service Tracking</div>
                    </div>
                </div>
                <div v-if="canLogin" class="flex items-center gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700"
                    >
                        Tableau de bord
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Connexion
                        </Link>
                    </template>
                </div>
            </div>
        </nav>

        <!-- Hero -->
        <section class="mx-auto max-w-7xl px-6 py-20 text-center lg:py-28">
            <h1 class="text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                Pilotez votre activite
                <span class="text-indigo-600">en toute clarte</span>
            </h1>
            <p class="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-slate-600">
                Plateforme integree de gestion du cycle de vente, du service apres-vente
                et du reporting pour MDA SERVICES. Suivez vos clients, factures, garanties
                et performances depuis un seul outil.
            </p>
            <div v-if="canLogin && !$page.props.auth.user" class="mt-10 flex items-center justify-center gap-4">
                <Link
                    :href="route('login')"
                    class="rounded-lg bg-indigo-600 px-8 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700"
                >
                    Acceder a la plateforme
                </Link>
            </div>
        </section>

        <!-- Features -->
        <section class="mx-auto max-w-7xl px-6 pb-20">
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="feature in features"
                    :key="feature.title"
                    class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm transition hover:shadow-md"
                >
                    <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-indigo-50">
                        <svg class="h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" :d="feature.icon" />
                        </svg>
                    </div>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">{{ feature.title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ feature.description }}</p>
                </div>
            </div>
        </section>

        <!-- Stats -->
        <section class="border-t border-slate-200 bg-white py-16">
            <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-6 text-center lg:grid-cols-4">
                <div>
                    <div class="text-3xl font-bold text-indigo-600">6</div>
                    <div class="mt-1 text-sm text-slate-500">Modules metier</div>
                </div>
                <div>
                    <div class="text-3xl font-bold text-indigo-600">3</div>
                    <div class="mt-1 text-sm text-slate-500">Roles utilisateurs</div>
                </div>
                <div>
                    <div class="text-3xl font-bold text-indigo-600">4</div>
                    <div class="mt-1 text-sm text-slate-500">Rapports & dashboards</div>
                </div>
                <div>
                    <div class="text-3xl font-bold text-indigo-600">PDF</div>
                    <div class="mt-1 text-sm text-slate-500">Exports & emails</div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-slate-200 bg-slate-50 py-8">
            <div class="mx-auto max-w-7xl px-6 text-center text-sm text-slate-400">
                &copy; 2025-2026 MDA SERVICES — Awae-Escalier 2, Yaounde, Cameroun.
                Developpe dans le cadre du Master 1 Management des Entreprises, IAE Montpellier.
            </div>
        </footer>
    </div>
</template>
