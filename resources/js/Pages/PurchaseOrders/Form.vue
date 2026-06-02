<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    form: Object,
    clients: Array,
    products: Array,
    submitLabel: { type: String, default: 'Enregistrer' },
});

defineEmits(['submit']);

function addItem() {
    props.form.items.push({ product_id: '', designation: '', quantity: 1, unit_price: 0 });
}

function removeItem(index) {
    props.form.items.splice(index, 1);
}

function onProductChange(index) {
    const item = props.form.items[index];
    const product = props.products.find(p => p.id === item.product_id);
    if (product) {
        item.designation = product.name;
        item.unit_price = parseFloat(product.selling_price);
    }
}

const totalHt = computed(() => props.form.items.reduce((sum, item) => sum + (item.quantity * item.unit_price), 0));
const totalTva = computed(() => Math.round(totalHt.value * 0.1925 * 100) / 100);
const totalTtc = computed(() => totalHt.value + totalTva.value);

function formatCurrency(value) {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(value || 0);
}
</script>

<template>
    <form @submit.prevent="$emit('submit')" class="space-y-6">
        <!-- Client -->
        <div>
            <InputLabel value="Client *" />
            <select v-model="form.client_id" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Sélectionner un client</option>
                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.raison_sociale }}</option>
            </select>
            <InputError :message="form.errors.client_id" class="mt-1" />
        </div>

        <!-- Items -->
        <div>
            <div class="flex items-center justify-between mb-3">
                <InputLabel value="Lignes de commande *" />
                <button type="button" @click="addItem" class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                    Ajouter une ligne
                </button>
            </div>

            <InputError :message="form.errors.items" class="mb-2" />

            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Produit</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Désignation</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500 w-24">Qté</th>
                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500 w-36">Prix unit.</th>
                            <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500 w-32">Total</th>
                            <th class="px-3 py-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="(item, index) in form.items" :key="index">
                            <td class="px-3 py-2">
                                <select v-model="item.product_id" @change="onProductChange(index)" class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Choisir...</option>
                                    <option v-for="p in products" :key="p.id" :value="p.id">{{ p.reference }} — {{ p.name }}</option>
                                </select>
                                <InputError :message="form.errors[`items.${index}.product_id`]" />
                            </td>
                            <td class="px-3 py-2">
                                <input v-model="item.designation" class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                <InputError :message="form.errors[`items.${index}.designation`]" />
                            </td>
                            <td class="px-3 py-2">
                                <input v-model.number="item.quantity" type="number" min="1" class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            </td>
                            <td class="px-3 py-2">
                                <input v-model.number="item.unit_price" type="number" step="0.01" min="0" class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            </td>
                            <td class="px-3 py-2 text-right text-sm font-medium text-gray-900">
                                {{ formatCurrency(item.quantity * item.unit_price) }}
                            </td>
                            <td class="px-3 py-2">
                                <button v-if="form.items.length > 1" type="button" @click="removeItem(index)" class="text-red-400 hover:text-red-600">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Totals -->
            <div class="mt-4 flex justify-end">
                <div class="w-64 space-y-1 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Total HT</span><span class="font-medium">{{ formatCurrency(totalHt) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">TVA (19,25%)</span><span class="font-medium">{{ formatCurrency(totalTva) }}</span></div>
                    <div class="flex justify-between border-t pt-1"><span class="font-semibold text-gray-900">Total TTC</span><span class="font-bold text-gray-900">{{ formatCurrency(totalTtc) }}</span></div>
                </div>
            </div>
        </div>

        <!-- Notes -->
        <div>
            <InputLabel value="Notes" />
            <textarea v-model="form.notes" rows="2" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
            <InputError :message="form.errors.notes" class="mt-1" />
        </div>

        <div class="flex items-center justify-end gap-3 border-t pt-6">
            <Link :href="route('purchase-orders.index')">
                <SecondaryButton type="button">Annuler</SecondaryButton>
            </Link>
            <PrimaryButton :disabled="form.processing">{{ submitLabel }}</PrimaryButton>
        </div>
    </form>
</template>
