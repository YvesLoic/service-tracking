<script setup>
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    form: Object,
    clientTypes: Array,
    submitLabel: { type: String, default: 'Enregistrer' },
});

defineEmits(['submit']);
</script>

<template>
    <form @submit.prevent="$emit('submit')" class="space-y-6">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <!-- Raison sociale -->
            <div class="sm:col-span-2">
                <InputLabel value="Raison sociale *" />
                <TextInput v-model="form.raison_sociale" class="mt-1 w-full" autofocus />
                <InputError :message="form.errors.raison_sociale" class="mt-1" />
            </div>

            <!-- Type -->
            <div>
                <InputLabel value="Type de client *" />
                <select
                    v-model="form.type"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option v-for="t in clientTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                </select>
                <InputError :message="form.errors.type" class="mt-1" />
            </div>

            <!-- Contact -->
            <div>
                <InputLabel value="Nom du contact" />
                <TextInput v-model="form.contact_name" class="mt-1 w-full" />
                <InputError :message="form.errors.contact_name" class="mt-1" />
            </div>

            <!-- Email -->
            <div>
                <InputLabel value="Email" />
                <TextInput v-model="form.email" type="email" class="mt-1 w-full" />
                <InputError :message="form.errors.email" class="mt-1" />
            </div>

            <!-- Telephone -->
            <div>
                <InputLabel value="Téléphone" />
                <TextInput v-model="form.telephone" class="mt-1 w-full" />
                <InputError :message="form.errors.telephone" class="mt-1" />
            </div>

            <!-- Adresse -->
            <div>
                <InputLabel value="Adresse" />
                <TextInput v-model="form.adresse" class="mt-1 w-full" />
                <InputError :message="form.errors.adresse" class="mt-1" />
            </div>

            <!-- Ville -->
            <div>
                <InputLabel value="Ville" />
                <TextInput v-model="form.ville" class="mt-1 w-full" />
                <InputError :message="form.errors.ville" class="mt-1" />
            </div>

            <!-- Notes -->
            <div class="sm:col-span-2">
                <InputLabel value="Notes" />
                <textarea
                    v-model="form.notes"
                    rows="3"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <InputError :message="form.errors.notes" class="mt-1" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t pt-6">
            <Link :href="route('clients.index')">
                <SecondaryButton type="button">Annuler</SecondaryButton>
            </Link>
            <PrimaryButton :disabled="form.processing">
                {{ submitLabel }}
            </PrimaryButton>
        </div>
    </form>
</template>
