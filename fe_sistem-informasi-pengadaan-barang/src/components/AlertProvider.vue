<template>
  <AppAlertModal
    :show="state.show"
    :type="state.type"
    :title="state.title"
    :message="state.message"
    :confirm-text="state.confirmText"
    :cancel-text="state.cancelText"
    :persistent="state.persistent"
    @confirm="confirm"
    @cancel="cancel"
    @close="cancel"
  />
</template>

<script setup>
import { useAlert } from '../composables/useAlert';
import AppAlertModal from './AppAlertModal.vue';

const { state, confirm, cancel } = useAlert();
</script>
