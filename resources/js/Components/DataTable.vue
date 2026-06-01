<script setup>
defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    emptyMessage: { type: String, default: 'Aucune donnée disponible.' },
});

defineEmits(['row-click']);
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500"
                        >
                            {{ col.label }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <!-- Loading skeleton -->
                    <template v-if="loading">
                        <tr v-for="i in 5" :key="'skel-' + i">
                            <td v-for="col in columns" :key="col.key" class="px-4 py-3">
                                <div class="h-4 animate-pulse rounded bg-gray-200" />
                            </td>
                        </tr>
                    </template>

                    <!-- Empty state -->
                    <tr v-else-if="rows.length === 0">
                        <td :colspan="columns.length" class="px-4 py-12 text-center text-sm text-gray-500">
                            {{ emptyMessage }}
                        </td>
                    </tr>

                    <!-- Data rows -->
                    <tr
                        v-else
                        v-for="(row, index) in rows"
                        :key="row.id || index"
                        class="hover:bg-gray-50 transition-colors cursor-pointer"
                        @click="$emit('row-click', row)"
                    >
                        <td v-for="col in columns" :key="col.key" class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">
                            <slot :name="'cell-' + col.key" :row="row" :value="row[col.key]">
                                {{ row[col.key] }}
                            </slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
