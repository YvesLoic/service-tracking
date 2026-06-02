<script setup>
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';

const props = defineProps({ configs: Array, availablePriorities: Array });

// Add form
const showAdd = ref(false);
const addForm = useForm({ priority: '', response_time_hours: '', resolution_time_hours: '' });
function submitAdd() {
    addForm.post(route('admin.sla.store'), { onSuccess: () => { showAdd.value = false; addForm.reset(); } });
}

// Edit form
const editing = ref(null);
const editForm = useForm({ response_time_hours: '', resolution_time_hours: '' });
function startEdit(config) {
    editing.value = config.id;
    editForm.response_time_hours = config.response_time_hours;
    editForm.resolution_time_hours = config.resolution_time_hours;
}
function submitEdit() {
    editForm.put(route('admin.sla.update', editing.value), { onSuccess: () => { editing.value = null; } });
}

// Delete
const confirmingDelete = ref(null);
function deleteConfig() {
    router.delete(route('admin.sla.destroy', confirmingDelete.value), { onFinish: () => { confirmingDelete.value = null; } });
}
</script>

<template>
    <Head title="Configuration SLA" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">Configuration SLA</h1>
                <PrimaryButton v-if="availablePriorities.length" @click="showAdd = true">Ajouter un SLA</PrimaryButton>
            </div>
        </template>

        <div class="space-y-4">
            <p class="text-sm text-gray-500">Définissez les délais cibles de première réponse et de résolution par niveau de priorité des tickets SAV.</p>

            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Priorité</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Délai réponse (heures)</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Délai résolution (heures)</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="config in configs" :key="config.id" class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <StatusBadge :label="config.priority_label" :color="config.priority_color" />
                            </td>
                            <td class="px-6 py-4 text-right">
                                <template v-if="editing === config.id">
                                    <input v-model.number="editForm.response_time_hours" type="number" min="1" class="w-24 rounded border-gray-300 text-sm text-right focus:border-indigo-500 focus:ring-indigo-500" />
                                </template>
                                <template v-else>
                                    <span class="text-sm font-medium text-gray-900">{{ config.response_time_hours }}h</span>
                                </template>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <template v-if="editing === config.id">
                                    <input v-model.number="editForm.resolution_time_hours" type="number" min="1" class="w-24 rounded border-gray-300 text-sm text-right focus:border-indigo-500 focus:ring-indigo-500" />
                                </template>
                                <template v-else>
                                    <span class="text-sm font-medium text-gray-900">{{ config.resolution_time_hours }}h</span>
                                </template>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <template v-if="editing === config.id">
                                        <PrimaryButton @click="submitEdit" :disabled="editForm.processing">Sauver</PrimaryButton>
                                        <SecondaryButton @click="editing = null">Annuler</SecondaryButton>
                                    </template>
                                    <template v-else>
                                        <button @click="startEdit(config)" class="text-gray-400 hover:text-indigo-600">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" /></svg>
                                        </button>
                                        <button @click="confirmingDelete = config.id" class="text-gray-400 hover:text-red-600">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="!configs.length" class="px-6 py-8 text-center text-sm text-gray-500">Aucune configuration SLA définie.</div>
            </div>
        </div>

        <!-- Add modal -->
        <Modal :show="showAdd" @close="showAdd = false" max-width="md">
            <form @submit.prevent="submitAdd" class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Ajouter une configuration SLA</h3>
                <div class="space-y-4">
                    <div>
                        <InputLabel value="Priorité" />
                        <select v-model="addForm.priority" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Sélectionner</option>
                            <option v-for="p in availablePriorities" :key="p.value" :value="p.value">{{ p.label }}</option>
                        </select>
                        <InputError :message="addForm.errors.priority" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="Délai de première réponse (heures)" />
                        <input v-model.number="addForm.response_time_hours" type="number" min="1" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <InputError :message="addForm.errors.response_time_hours" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="Délai de résolution (heures)" />
                        <input v-model.number="addForm.resolution_time_hours" type="number" min="1" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <InputError :message="addForm.errors.resolution_time_hours" class="mt-1" />
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="showAdd = false">Annuler</SecondaryButton>
                    <PrimaryButton :disabled="addForm.processing">Ajouter</PrimaryButton>
                </div>
            </form>
        </Modal>

        <ConfirmModal :show="!!confirmingDelete" title="Supprimer le SLA" message="Etes-vous sur de vouloir supprimer cette configuration SLA ?" confirm-label="Supprimer" @confirm="deleteConfig" @cancel="confirmingDelete = null" />
    </AuthenticatedLayout>
</template>
