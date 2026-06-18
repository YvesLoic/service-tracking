<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: { type: Array, required: true },
});
</script>

<template>
    <nav v-if="links.length > 3" class="flex items-center justify-center gap-1 mt-6">
        <template v-for="(link, index) in links" :key="index">
            <Link
                v-if="link.url"
                :href="link.url"
                class="inline-flex items-center rounded-lg border px-3 py-2 text-sm transition-colors"
                :class="link.active
                    ? 'border-indigo-500 bg-indigo-50 text-indigo-700 font-semibold'
                    : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                v-html="link.label"
                preserve-scroll
            />
            <span
                v-else
                class="inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-400"
                v-html="link.label"
            />
        </template>
    </nav>
</template>
