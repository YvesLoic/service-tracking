<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-gradient-to-br from-slate-50 to-blue-50 pt-6 sm:justify-center sm:pt-0">
        <div>
            <Link href="/" class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white shadow-lg shadow-indigo-200">
                    MDA
                </div>
                <div>
                    <div class="text-lg font-bold text-slate-800">MDA SERVICES</div>
                    <div class="text-xs text-slate-500">Service Tracking</div>
                </div>
            </Link>
        </div>

        <div class="mt-8 w-full overflow-hidden rounded-xl border border-slate-200 bg-white px-6 py-8 shadow-sm sm:max-w-md">
            <slot />
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">
            &copy; 2025-2026 MDA SERVICES — IAE Montpellier
        </p>
    </div>
</template>
