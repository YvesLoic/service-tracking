<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashMessages from '@/Components/FlashMessages.vue';

const sidebarOpen = ref(false);
const page = usePage();
const user = computed(() => page.props.auth.user);

const navigation = computed(() => {
    const role = user.value?.role;
    const items = [
        { name: 'Tableau de bord', href: 'dashboard', icon: 'dashboard', roles: ['admin', 'gestionnaire', 'technicien'] },
        { name: 'Clients', href: 'clients.index', icon: 'clients', roles: ['admin', 'gestionnaire'] },
        { name: 'Produits', href: 'products.index', icon: 'products', roles: ['admin', 'gestionnaire'] },
        { name: 'Bons de commande', href: 'purchase-orders.index', icon: 'orders', roles: ['admin', 'gestionnaire'] },
        { name: 'Factures', href: 'invoices.index', icon: 'invoices', roles: ['admin', 'gestionnaire'] },
        { name: 'Paiements', href: 'payments.index', icon: 'payments', roles: ['admin', 'gestionnaire'] },
        { name: 'Tickets SAV', href: 'sav-tickets.index', icon: 'tickets', roles: ['admin', 'gestionnaire', 'technicien'] },
        { name: 'Garanties', href: 'warranties.index', icon: 'warranties', roles: ['admin', 'gestionnaire', 'technicien'] },
        { name: 'Reporting SAV', href: 'sav-reports.index', icon: 'reports', roles: ['admin', 'gestionnaire', 'technicien'] },
        { name: 'Rentabilité', href: 'reports.profitability', icon: 'reports', roles: ['admin', 'gestionnaire'] },
        { name: 'Rapport financier', href: 'reports.financial', icon: 'reports', roles: ['admin'] },
        { name: 'Encaissements', href: 'reports.collections', icon: 'payments', roles: ['admin', 'gestionnaire'] },
        { name: 'Synthèse Direction', href: 'direction.synthesis', icon: 'reports', roles: ['admin'] },
        { name: 'Rentabilité réelle', href: 'direction.profitability', icon: 'reports', roles: ['admin'] },
        { name: 'Utilisateurs', href: 'admin.users.index', icon: 'clients', roles: ['admin'] },
        { name: 'Configuration SLA', href: 'admin.sla.index', icon: 'warranties', roles: ['admin'] },
    ];
    return items.filter(item => item.roles.includes(role));
});

const icons = {
    dashboard: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
    clients: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
    products: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
    orders: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    invoices: 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
    payments: 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
    tickets: 'M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z',
    warranties: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
    reports: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
};
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Mobile sidebar overlay -->
        <div
            v-show="sidebarOpen"
            class="fixed inset-0 z-40 bg-gray-600/75 transition-opacity lg:hidden"
            @click="sidebarOpen = false"
        />

        <!-- Sidebar -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 flex flex-col transform bg-gray-900 transition-transform duration-300 ease-in-out lg:translate-x-0"
        >
            <!-- Logo -->
            <div class="flex h-16 items-center gap-3 px-6 border-b border-gray-800">
                <ApplicationLogo class="h-8 w-8 text-indigo-400" />
                <span class="text-lg font-bold text-white">ServiceTrack</span>
            </div>

            <!-- Navigation (scrollable) -->
            <nav class="flex-1 overflow-y-auto mt-4 space-y-1 px-3 pb-4">
                <Link
                    v-for="item in navigation"
                    :key="item.name"
                    :href="route(item.href)"
                    :class="[
                        route().current(item.href) || route().current(item.href.replace('.index', '.*'))
                            ? 'bg-gray-800 text-white'
                            : 'text-gray-300 hover:bg-gray-800 hover:text-white',
                        'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                    ]"
                >
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" :d="icons[item.icon]" />
                    </svg>
                    {{ item.name }}
                </Link>
            </nav>

            <!-- User info bottom (sticky) -->
            <div class="shrink-0 border-t border-gray-800 p-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white">
                        {{ user?.name?.charAt(0).toUpperCase() }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="truncate text-sm font-medium text-white">{{ user?.name }}</p>
                        <p class="truncate text-xs text-gray-400">{{ user?.role_label }}</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <div class="lg:pl-64">
            <!-- Top navbar -->
            <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-gray-200 bg-white px-4 shadow-sm sm:px-6">
                <!-- Mobile menu button -->
                <button
                    @click="sidebarOpen = true"
                    class="text-gray-500 hover:text-gray-700 lg:hidden"
                >
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <!-- Page heading -->
                <div class="flex-1">
                    <slot name="header" />
                </div>

                <!-- Right side -->
                <div class="flex items-center gap-4">
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 transition-colors">
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold">
                                    {{ user?.name?.charAt(0).toUpperCase() }}
                                </div>
                                <span class="hidden sm:block">{{ user?.name }}</span>
                                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                        </template>
                        <template #content>
                            <DropdownLink :href="route('profile.edit')">Profil</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">Déconnexion</DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </header>

            <!-- Flash messages -->
            <FlashMessages />

            <!-- Page content -->
            <main class="p-4 sm:p-6 lg:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>
