<template>
  <span :class="computedClass">
    {{ status }}
  </span>
</template>

<script setup>
import { computed } from 'vue'
import { statusBadgeClass } from '@/utils/statusStyle'

const props = defineProps({
  status: {
    type: String,
    required: true
  }
})

const computedClass = computed(() => statusBadgeClass(props.status))
</script>
