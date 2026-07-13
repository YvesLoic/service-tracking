<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({ ticket: Object, sla: Object, technicians: Array });
const t = computed(() => props.ticket);

const statusLabels = { ouvert: 'Ouvert', assigne: 'Assigné', diagnostic: 'En diagnostic', reparation: 'En réparation', resolu: 'Résolu', non_reparable: 'Non réparable', cloture: 'Clôturé' };
const statusColors = { ouvert: 'blue', assigne: 'indigo', diagnostic: 'yellow', reparation: 'orange', resolu: 'green', non_reparable: 'red', cloture: 'gray' };
const priorityLabels = { basse: 'Basse', moyenne: 'Moyenne', haute: 'Haute', critique: 'Critique' };
const priorityColors = { basse: 'gray', moyenne: 'blue', haute: 'orange', critique: 'red' };
const faultLabels = { choc: 'Choc physique', surtension: 'Surtension', defaut_fabrication: 'Défaut fabrication', usure: 'Usure', probleme_logiciel: 'Problème logiciel', autre: 'Autre' };

function fmtDate(d) { return d ? new Date(d).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' }) : '—'; }
function fmt(v) { return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 2 }).format(v || 0); }

// Workflow transitions
const transitions = {
    ouvert: ['assigne'],
    assigne: ['diagnostic'],
    diagnostic: ['reparation'],
    reparation: ['resolu', 'non_reparable'],
    resolu: ['cloture'],
    non_reparable: ['cloture'],
};
const nextStatuses = computed(() => transitions[t.value.status] || []);

// Assign modal
const showAssign = ref(false);
const assignForm = useForm({ assigned_to: props.ticket.assigned_to || '' });
function submitAssign() {
    assignForm.post(route('sav-tickets.assign', t.value.id), { onSuccess: () => { showAssign.value = false; } });
}

// Comment form
const commentForm = useForm({ body: '' });
function submitComment() {
    commentForm.post(route('sav-tickets.comment', t.value.id), { onSuccess: () => { commentForm.body = ''; } });
}

// Status update modal
const showStatusModal = ref(false);
const targetStatus = ref('');
const statusForm = useForm({ status: '', resolution_notes: '', labor_hours: null, labor_cost: null, parts_cost: null });
function openStatusModal(status) {
    targetStatus.value = status;
    statusForm.status = status;
    statusForm.resolution_notes = '';
    statusForm.labor_hours = null;
    statusForm.labor_cost = null;
    statusForm.parts_cost = null;
    showStatusModal.value = true;
}
function submitStatus() {
    statusForm.post(route('sav-tickets.update-status', t.value.id), { onSuccess: () => { showStatusModal.value = false; } });
}

// SLA check
const slaResponseBreached = computed(() => {
    if (!props.sla || !t.value.assigned_at || !t.value.opened_at) return false;
    return (new Date(t.value.assigned_at) - new Date(t.value.opened_at)) / 3600000 > props.sla.response_time_hours;
});
const slaResolutionBreached = computed(() => {
    if (!props.sla || !t.value.resolved_at || !t.value.opened_at) return false;
    return (new Date(t.value.resolved_at) - new Date(t.value.opened_at)) / 3600000 > props.sla.resolution_time_hours;
});
</script>

<template>
    <Head :title="ticket.ticket_number" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <h1 class="text-xl font-semibold text-gray-900">{{ t.ticket_number }}</h1>
                    <StatusBadge :label="statusLabels[t.status]" :color="statusColors[t.status]" />
                    <StatusBadge :label="priorityLabels[t.priority]" :color="priorityColors[t.priority]" />
                    <StatusBadge :label="t.is_under_warranty ? 'Sous garantie' : 'Hors garantie'" :color="t.is_under_warranty ? 'green' : 'gray'" />
                </div>
                <div class="flex gap-2">
                    <SecondaryButton v-if="!t.assigned_to || t.status === 'ouvert'" @click="showAssign = true">Assigner</SecondaryButton>
                    <PrimaryButton v-for="ns in nextStatuses" :key="ns" @click="openStatusModal(ns)">
                        {{ statusLabels[ns] }}
                    </PrimaryButton>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Info cards -->
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-xs font-semibold uppercase text-gray-500 mb-2">Client</h3>
                    <p class="font-medium text-gray-900">{{ t.client?.raison_sociale }}</p>
                    <p v-if="t.client?.telephone" class="text-sm text-gray-500">{{ t.client.telephone }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-xs font-semibold uppercase text-gray-500 mb-2">Produit</h3>
                    <p class="font-medium text-gray-900">{{ t.product?.name }}</p>
                    <p class="text-sm text-gray-500">{{ t.product?.reference }}</p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-xs font-semibold uppercase text-gray-500 mb-2">Panne</h3>
                    <p class="font-medium text-gray-900">{{ faultLabels[t.fault_type] || t.fault_type }}</p>
                    <p class="text-sm text-gray-500">Par {{ t.creator?.name }}</p>
                </div>
            </div>

            <!-- Timestamps & SLA -->
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Chronologie & SLA</h3>
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4 text-sm">
                    <div><dt class="text-gray-500">Ouvert</dt><dd class="font-medium">{{ fmtDate(t.opened_at) }}</dd></div>
                    <div>
                        <dt class="text-gray-500">Assigné</dt>
                        <dd class="font-medium">{{ fmtDate(t.assigned_at) }}
                            <StatusBadge v-if="slaResponseBreached" label="SLA dépassé" color="red" />
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Résolu</dt>
                        <dd class="font-medium">{{ fmtDate(t.resolved_at) }}
                            <StatusBadge v-if="slaResolutionBreached" label="SLA dépassé" color="red" />
                        </dd>
                    </div>
                    <div><dt class="text-gray-500">Clôturé</dt><dd class="font-medium">{{ fmtDate(t.closed_at) }}</dd></div>
                </dl>
                <div v-if="t.resolution_time_hours" class="mt-3 text-sm text-gray-600">Délai résolution : <strong>{{ t.resolution_time_hours }}h</strong></div>
                <div v-if="sla" class="mt-2 text-xs text-gray-400">SLA : réponse {{ sla.response_time_hours }}h / résolution {{ sla.resolution_time_hours }}h</div>
            </div>

            <!-- Description -->
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-2">Description</h3>
                <p class="whitespace-pre-line text-sm text-gray-700">{{ t.description }}</p>
            </div>

            <!-- Costs -->
            <div v-if="t.total_cost" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-3">Coûts d'intervention</h3>
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4 text-sm">
                    <div><dt class="text-gray-500">Heures</dt><dd class="font-medium">{{ t.labor_hours || 0 }}h</dd></div>
                    <div><dt class="text-gray-500">Main d'oeuvre</dt><dd class="font-medium">{{ fmt(t.labor_cost) }}</dd></div>
                    <div><dt class="text-gray-500">Pièces</dt><dd class="font-medium">{{ fmt(t.parts_cost) }}</dd></div>
                    <div><dt class="text-gray-500">Total</dt><dd class="font-bold text-lg">{{ fmt(t.total_cost) }}</dd></div>
                </dl>
                <p class="mt-2 text-xs" :class="t.is_under_warranty ? 'text-green-600' : 'text-red-600'">
                    {{ t.is_under_warranty ? 'A la charge de l\'entreprise (sous garantie)' : 'Facturé au client (hors garantie)' }}
                </p>
            </div>

            <!-- Resolution notes -->
            <div v-if="t.resolution_notes" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 mb-2">Notes de résolution</h3>
                <p class="whitespace-pre-line text-sm text-gray-700">{{ t.resolution_notes }}</p>
            </div>

            <!-- Comments -->
            <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Fil de discussion ({{ t.comments?.length || 0 }})</h3>
                </div>

                <div v-if="t.comments?.length" class="divide-y divide-gray-50">
                    <div v-for="comment in t.comments" :key="comment.id" class="px-6 py-4">
                        <div class="flex items-center gap-2 mb-1">
                            <div class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">{{ comment.user?.name?.charAt(0).toUpperCase() }}</div>
                            <span class="text-sm font-medium text-gray-900">{{ comment.user?.name }}</span>
                            <span class="text-xs text-gray-400">{{ fmtDate(comment.created_at) }}</span>
                        </div>
                        <p class="ml-9 whitespace-pre-line text-sm text-gray-700">{{ comment.body }}</p>
                    </div>
                </div>
                <div v-else class="px-6 py-6 text-center text-sm text-gray-400">Aucun commentaire.</div>

                <!-- Add comment form -->
                <div class="border-t border-gray-100 px-6 py-4">
                    <form @submit.prevent="submitComment" class="flex gap-3">
                        <textarea v-model="commentForm.body" rows="2" placeholder="Ajouter un commentaire..." class="flex-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <PrimaryButton :disabled="commentForm.processing || !commentForm.body.trim()" class="self-end">Envoyer</PrimaryButton>
                    </form>
                    <InputError :message="commentForm.errors.body" class="mt-1" />
                </div>
            </div>
        </div>

        <!-- Assign modal -->
        <Modal :show="showAssign" @close="showAssign = false" max-width="md">
            <form @submit.prevent="submitAssign" class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Assigner un technicien</h3>
                <select v-model="assignForm.assigned_to" class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option v-for="tech in technicians" :key="tech.id" :value="tech.id">{{ tech.name }}</option>
                </select>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="showAssign = false">Annuler</SecondaryButton>
                    <PrimaryButton :disabled="assignForm.processing">Assigner</PrimaryButton>
                </div>
            </form>
        </Modal>

        <!-- Status update modal -->
        <Modal :show="showStatusModal" @close="showStatusModal = false" max-width="lg">
            <form @submit.prevent="submitStatus" class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Passer en : {{ statusLabels[targetStatus] }}</h3>

                <div v-if="['resolu', 'non_reparable'].includes(targetStatus)" class="space-y-4 mb-4">
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <InputLabel value="Heures passées" />
                            <input v-model.number="statusForm.labor_hours" type="number" step="0.5" min="0" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        </div>
                        <div>
                            <InputLabel value="Coût main d'oeuvre" />
                            <input v-model.number="statusForm.labor_cost" type="number" step="100" min="0" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        </div>
                        <div>
                            <InputLabel value="Coût pièces" />
                            <input v-model.number="statusForm.parts_cost" type="number" step="100" min="0" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        </div>
                    </div>
                </div>

                <div>
                    <InputLabel value="Notes" />
                    <textarea v-model="statusForm.resolution_notes" rows="3" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="showStatusModal = false">Annuler</SecondaryButton>
                    <PrimaryButton :disabled="statusForm.processing">Confirmer</PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
