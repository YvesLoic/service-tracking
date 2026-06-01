<script setup>
defineProps({
    title: { type: String, required: true },
    value: { type: [String, Number], required: true },
    icon: { type: String, default: null },
    trend: { type: Number, default: null },
    color: { type: String, default: 'indigo' },
});

const colorMap = {
    indigo: 'bg-indigo-50 text-indigo-600',
    green: 'bg-green-50 text-green-600',
    red: 'bg-red-50 text-red-600',
    yellow: 'bg-yellow-50 text-yellow-600',
    blue: 'bg-blue-50 text-blue-600',
};
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500">{{ title }}</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ value }}</p>
                <p v-if="trend !== null" class="mt-1 flex items-center gap-1 text-xs font-medium" :class="trend >= 0 ? 'text-green-600' : 'text-red-600'">
                    <svg class="h-3.5 w-3.5" :class="trend >= 0 ? '' : 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                    {{ Math.abs(trend) }}%
                </p>
            </div>
            <div v-if="icon" :class="[colorMap[color] || colorMap.indigo, 'rounded-lg p-2.5']">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" :d="icon" />
                </svg>
            </div>
        </div>
    </div>
</template>
