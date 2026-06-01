<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({ invoice: Object, unpaidInvoices: Array, methods: Array });

const form = useForm({
    invoice_id: props.invoice?.id || '',
    amount: '',
    payment_date: new Date().toISOString().slice(0, 10),
    method: 'virement',
    reference: '',
    notes: '',
});

const selectedInvoice = computed(() => {
    return props.unpaidInvoices.find(i => i.id === parseInt(form.invoice_id));
});

const remaining = computed(() => {
    if (!selectedInvoice.value) return 0;
    return selectedInvoice.value.remaining;
});

function fillRemaining() {
    form.amount = remaining.value;
}

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v || 0); }

function submit() { form.post(route('payments.store')); }
</script>

<template>
    <Head title="Nouveau paiement" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Enregistrer un paiement</h1></template>

        <div class="mx-auto max-w-2xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <form @submit.prevent="submit" class="space-y-6">
                <!-- Invoice -->
                <div>
                    <InputLabel value="Facture *" />
                    <select v-model="form.invoice_id" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Sélectionner une facture</option>
                        <option v-for="inv in unpaidInvoices" :key="inv.id" :value="inv.id">
                            {{ inv.invoice_number }} — {{ inv.client?.raison_sociale }} (reste: {{ fmt(inv.remaining) }})
                        </option>
                    </select>
                    <InputError :message="form.errors.invoice_id" class="mt-1" />
                </div>

                <!-- Info box -->
                <div v-if="selectedInvoice" class="rounded-lg bg-indigo-50 p-4 text-sm">
                    <div class="grid grid-cols-3 gap-4">
                        <div><span class="text-gray-500">Total TTC</span><p class="font-semibold">{{ fmt(selectedInvoice.total_ttc) }}</p></div>
                        <div><span class="text-gray-500">Déjà payé</span><p class="font-semibold text-green-700">{{ fmt(selectedInvoice.total_ttc - selectedInvoice.remaining) }}</p></div>
                        <div><span class="text-gray-500">Reste dû</span><p class="font-semibold text-red-600">{{ fmt(remaining) }}</p></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <!-- Amount -->
                    <div>
                        <InputLabel value="Montant *" />
                        <div class="relative mt-1">
                            <input v-model.number="form.amount" type="number" step="0.01" min="0.01" :max="remaining" class="w-full rounded-md border-gray-300 pr-20 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            <button v-if="remaining > 0" type="button" @click="fillRemaining" class="absolute inset-y-0 right-0 flex items-center px-3 text-xs font-medium text-indigo-600 hover:text-indigo-800">Tout</button>
                        </div>
                        <InputError :message="form.errors.amount" class="mt-1" />
                    </div>

                    <!-- Date -->
                    <div>
                        <InputLabel value="Date du paiement *" />
                        <input v-model="form.payment_date" type="date" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <InputError :message="form.errors.payment_date" class="mt-1" />
                    </div>

                    <!-- Method -->
                    <div>
                        <InputLabel value="Mode de règlement *" />
                        <select v-model="form.method" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option v-for="m in methods" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>
                        <InputError :message="form.errors.method" class="mt-1" />
                    </div>

                    <!-- Reference -->
                    <div>
                        <InputLabel value="Référence du paiement" />
                        <input v-model="form.reference" type="text" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <InputError :message="form.errors.reference" class="mt-1" />
                    </div>
                </div>

                <!-- Notes -->
                <div>
                    <InputLabel value="Notes" />
                    <textarea v-model="form.notes" rows="2" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                </div>

                <div class="flex items-center justify-end gap-3 border-t pt-6">
                    <Link :href="route('payments.index')"><SecondaryButton type="button">Annuler</SecondaryButton></Link>
                    <PrimaryButton :disabled="form.processing">Enregistrer le paiement</PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
