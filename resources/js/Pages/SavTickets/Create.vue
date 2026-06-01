<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({ clients: Array, products: Array, technicians: Array, faultTypes: Array, priorities: Array });

const form = useForm({
    client_id: '',
    product_id: '',
    fault_type: '',
    description: '',
    priority: 'moyenne',
    assigned_to: '',
});

function submit() { form.post(route('sav-tickets.store')); }
</script>

<template>
    <Head title="Nouveau ticket SAV" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Nouveau ticket SAV</h1></template>

        <div class="mx-auto max-w-2xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <InputLabel value="Client *" />
                        <select v-model="form.client_id" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Sélectionner</option>
                            <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.raison_sociale }}</option>
                        </select>
                        <InputError :message="form.errors.client_id" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="Produit *" />
                        <select v-model="form.product_id" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Sélectionner</option>
                            <option v-for="p in products" :key="p.id" :value="p.id">{{ p.reference }} — {{ p.name }}</option>
                        </select>
                        <InputError :message="form.errors.product_id" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="Type de panne *" />
                        <select v-model="form.fault_type" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Sélectionner</option>
                            <option v-for="f in faultTypes" :key="f.value" :value="f.value">{{ f.label }}</option>
                        </select>
                        <InputError :message="form.errors.fault_type" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="Priorité *" />
                        <select v-model="form.priority" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option v-for="p in priorities" :key="p.value" :value="p.value">{{ p.label }}</option>
                        </select>
                        <InputError :message="form.errors.priority" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="Technicien assigné" />
                        <select v-model="form.assigned_to" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Non assigné</option>
                            <option v-for="t in technicians" :key="t.id" :value="t.id">{{ t.name }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <InputLabel value="Description du problème *" />
                    <textarea v-model="form.description" rows="4" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    <InputError :message="form.errors.description" class="mt-1" />
                </div>
                <p class="text-sm text-gray-500">La vérification de garantie sera effectuée automatiquement.</p>
                <div class="flex items-center justify-end gap-3 border-t pt-6">
                    <Link :href="route('sav-tickets.index')"><SecondaryButton type="button">Annuler</SecondaryButton></Link>
                    <PrimaryButton :disabled="form.processing">Créer le ticket</PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
