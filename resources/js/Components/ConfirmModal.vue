<script setup>
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: 'Confirmer l\'action' },
    message: { type: String, default: 'Etes-vous sur de vouloir continuer ?' },
    confirmLabel: { type: String, default: 'Confirmer' },
    cancelLabel: { type: String, default: 'Annuler' },
});

defineEmits(['confirm', 'cancel']);
</script>

<template>
    <Modal :show="show" @close="$emit('cancel')" max-width="md">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900">{{ title }}</h3>
            <p class="mt-2 text-sm text-gray-600">{{ message }}</p>
            <div class="mt-6 flex justify-end gap-3">
                <SecondaryButton @click="$emit('cancel')">{{ cancelLabel }}</SecondaryButton>
                <DangerButton @click="$emit('confirm')">{{ confirmLabel }}</DangerButton>
            </div>
        </div>
    </Modal>
</template>
