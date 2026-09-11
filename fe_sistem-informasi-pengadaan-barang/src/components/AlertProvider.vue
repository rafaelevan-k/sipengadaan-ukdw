<template>
  <AppAlertModal
    :show="state.show"
    :type="state.type"
    :title="state.title"
    :message="state.message"
    :confirm-text="state.confirmText"
    :cancel-text="state.cancelText"
    :persistent="state.persistent"
    :confirm-button-class="state.confirmButtonClass"
    :action-text="state.actionText"
    :action-url="state.actionUrl"
    :input-label="state.inputLabel"
    :input-placeholder="state.inputPlaceholder"
    :input-required="state.inputRequired"
    :input-value="state.inputValue"
    @confirm="confirm"
    @input="setInputValue"
    @cancel="cancel"
    @close="cancel"
  />
</template>

<script setup>
import { useAlert } from '../composables/useAlert';
import AppAlertModal from './AppAlertModal.vue';

const { state, confirm, setInputValue, cancel } = useAlert();
</script>
