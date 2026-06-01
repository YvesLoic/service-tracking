<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    form: Object,
    categories: Array,
    submitLabel: { type: String, default: 'Enregistrer' },
});

defineEmits(['submit']);

const margin = computed(() => (props.form.selling_price || 0) - (props.form.purchase_price || 0));
const marginPercent = computed(() => {
    if (!props.form.selling_price) return 0;
    return ((margin.value / props.form.selling_price) * 100).toFixed(1);
});

const showStock = computed(() => props.form.category !== 'prestation');
</script>

<template>
    <form @submit.prevent="$emit('submit')" class="space-y-6">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <!-- Nom -->
            <div class="sm:col-span-2">
                <InputLabel value="Nom du produit *" />
                <TextInput v-model="form.name" class="mt-1 w-full" autofocus />
                <InputError :message="form.errors.name" class="mt-1" />
            </div>

            <!-- Référence -->
            <div>
                <InputLabel value="Référence *" />
                <TextInput v-model="form.reference" class="mt-1 w-full" />
                <InputError :message="form.errors.reference" class="mt-1" />
            </div>

            <!-- Catégorie -->
            <div>
                <InputLabel value="Catégorie *" />
                <select
                    v-model="form.category"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option v-for="c in categories" :key="c.value" :value="c.value">{{ c.label }}</option>
                </select>
                <InputError :message="form.errors.category" class="mt-1" />
            </div>

            <!-- Prix d'achat -->
            <div>
                <InputLabel value="Prix d'achat HT *" />
                <input
                    v-model.number="form.purchase_price"
                    type="number"
                    step="0.01"
                    min="0"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <InputError :message="form.errors.purchase_price" class="mt-1" />
            </div>

            <!-- Prix de vente -->
            <div>
                <InputLabel value="Prix de vente HT *" />
                <input
                    v-model.number="form.selling_price"
                    type="number"
                    step="0.01"
                    min="0"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <InputError :message="form.errors.selling_price" class="mt-1" />
            </div>

            <!-- Marge calculée -->
            <div class="sm:col-span-2 rounded-lg bg-gray-50 p-4">
                <p class="text-sm text-gray-600">
                    Marge unitaire :
                    <span class="font-semibold" :class="marginPercent >= 20 ? 'text-green-700' : marginPercent >= 10 ? 'text-yellow-700' : 'text-red-700'">
                        {{ new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XAF', maximumFractionDigits: 0 }).format(margin) }}
                        ({{ marginPercent }}%)
                    </span>
                </p>
            </div>

            <!-- Durée garantie -->
            <div>
                <InputLabel value="Durée de garantie (mois)" />
                <input
                    v-model.number="form.warranty_duration_months"
                    type="number"
                    min="0"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <InputError :message="form.errors.warranty_duration_months" class="mt-1" />
            </div>

            <!-- Actif -->
            <div class="flex items-end">
                <label class="flex items-center gap-2">
                    <input type="checkbox" v-model="form.is_active" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                    <span class="text-sm text-gray-700">Produit actif</span>
                </label>
            </div>

            <!-- Stock (seulement pour matériel et consommable) -->
            <template v-if="showStock">
                <div>
                    <InputLabel value="Quantité en stock" />
                    <input
                        v-model.number="form.stock_quantity"
                        type="number"
                        min="0"
                        class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <InputError :message="form.errors.stock_quantity" class="mt-1" />
                </div>

                <div>
                    <InputLabel value="Seuil d'alerte stock" />
                    <input
                        v-model.number="form.stock_alert_threshold"
                        type="number"
                        min="0"
                        class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <InputError :message="form.errors.stock_alert_threshold" class="mt-1" />
                </div>
            </template>

            <!-- Description -->
            <div class="sm:col-span-2">
                <InputLabel value="Description" />
                <textarea
                    v-model="form.description"
                    rows="3"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <InputError :message="form.errors.description" class="mt-1" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t pt-6">
            <Link :href="route('products.index')">
                <SecondaryButton type="button">Annuler</SecondaryButton>
            </Link>
            <PrimaryButton :disabled="form.processing">
                {{ submitLabel }}
            </PrimaryButton>
        </div>
    </form>
</template>
