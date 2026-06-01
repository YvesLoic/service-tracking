<script setup>
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({ purchaseOrder: Object, clients: Array, products: Array, validatedPOs: Array });

const form = useForm({
    client_id: props.purchaseOrder?.client_id || '',
    purchase_order_id: props.purchaseOrder?.id || '',
    issued_at: new Date().toISOString().slice(0, 10),
    due_at: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10),
    notes: '',
    items: props.purchaseOrder
        ? props.purchaseOrder.items.map(i => ({ product_id: i.product_id, designation: i.designation, quantity: i.quantity, unit_price: parseFloat(i.unit_price) }))
        : [{ product_id: '', designation: '', quantity: 1, unit_price: 0 }],
});

// When selecting a PO, load its items
watch(() => form.purchase_order_id, (poId) => {
    if (!poId) return;
    const po = props.validatedPOs.find(p => p.id === parseInt(poId));
    if (po) {
        form.client_id = po.client_id;
    }
});

function addItem() { form.items.push({ product_id: '', designation: '', quantity: 1, unit_price: 0 }); }
function removeItem(i) { form.items.splice(i, 1); }
function onProductChange(i) {
    const item = form.items[i];
    const prod = props.products.find(p => p.id === item.product_id);
    if (prod) { item.designation = prod.name; item.unit_price = parseFloat(prod.selling_price); }
}

const totalHt = computed(() => form.items.reduce((s, i) => s + i.quantity * i.unit_price, 0));
const totalTva = computed(() => Math.round(totalHt.value * 0.1925 * 100) / 100);
const totalTtc = computed(() => totalHt.value + totalTva.value);
const irAmount = computed(() => Math.round(totalTtc.value * 0.055 * 100) / 100);
const netAmount = computed(() => totalTtc.value - irAmount.value);

function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(v || 0); }

function submit() { form.post(route('invoices.store')); }
</script>

<template>
    <Head title="Nouvelle facture" />
    <AuthenticatedLayout>
        <template #header><h1 class="text-xl font-semibold text-gray-900">Nouvelle facture</h1></template>

        <div class="mx-auto max-w-4xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <form @submit.prevent="submit" class="space-y-6">
                <!-- From PO or manual -->
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div v-if="!purchaseOrder">
                        <InputLabel value="Depuis un bon de commande (optionnel)" />
                        <select v-model="form.purchase_order_id" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Facture libre</option>
                            <option v-for="po in validatedPOs" :key="po.id" :value="po.id">{{ po.reference }} — {{ po.client?.raison_sociale }}</option>
                        </select>
                    </div>
                    <div v-else>
                        <InputLabel value="Bon de commande" />
                        <p class="mt-1 text-sm font-medium text-gray-900">{{ purchaseOrder.reference }}</p>
                    </div>

                    <div>
                        <InputLabel value="Client *" />
                        <select v-model="form.client_id" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Sélectionner</option>
                            <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.raison_sociale }}</option>
                        </select>
                        <InputError :message="form.errors.client_id" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel value="Date d'émission *" />
                        <input v-model="form.issued_at" type="date" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <InputError :message="form.errors.issued_at" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel value="Date d'échéance *" />
                        <input v-model="form.due_at" type="date" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <InputError :message="form.errors.due_at" class="mt-1" />
                    </div>
                </div>

                <!-- Items -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <InputLabel value="Lignes de facture *" />
                        <button type="button" @click="addItem" class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                            Ajouter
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
                                    <th class="w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="(item, index) in form.items" :key="index">
                                    <td class="px-3 py-2">
                                        <select v-model="item.product_id" @change="onProductChange(index)" class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="">—</option>
                                            <option v-for="p in products" :key="p.id" :value="p.id">{{ p.reference }} — {{ p.name }}</option>
                                        </select>
                                    </td>
                                    <td class="px-3 py-2"><input v-model="item.designation" class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" /></td>
                                    <td class="px-3 py-2"><input v-model.number="item.quantity" type="number" min="1" class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" /></td>
                                    <td class="px-3 py-2"><input v-model.number="item.unit_price" type="number" step="0.01" min="0" class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" /></td>
                                    <td class="px-3 py-2 text-right text-sm font-medium">{{ fmt(item.quantity * item.unit_price) }}</td>
                                    <td class="px-3 py-2">
                                        <button v-if="form.items.length > 1" type="button" @click="removeItem(index)" class="text-red-400 hover:text-red-600">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Totals with IR -->
                    <div class="mt-4 flex justify-end">
                        <div class="w-72 space-y-1 text-sm">
                            <div class="flex justify-between"><span class="text-gray-500">Total HT</span><span class="font-medium">{{ fmt(totalHt) }}</span></div>
                            <div class="flex justify-between"><span class="text-gray-500">TVA (19,25%)</span><span class="font-medium">{{ fmt(totalTva) }}</span></div>
                            <div class="flex justify-between border-t pt-1"><span class="font-semibold">Total TTC</span><span class="font-bold">{{ fmt(totalTtc) }}</span></div>
                            <div class="flex justify-between text-red-600"><span>IR (5,5%)</span><span class="font-medium">- {{ fmt(irAmount) }}</span></div>
                            <div class="flex justify-between border-t pt-1 text-green-700"><span class="font-semibold">Net à percevoir</span><span class="font-bold">{{ fmt(netAmount) }}</span></div>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div>
                    <InputLabel value="Notes" />
                    <textarea v-model="form.notes" rows="2" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                </div>

                <div class="flex items-center justify-end gap-3 border-t pt-6">
                    <Link :href="route('invoices.index')"><SecondaryButton type="button">Annuler</SecondaryButton></Link>
                    <PrimaryButton :disabled="form.processing">Créer la facture</PrimaryButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
