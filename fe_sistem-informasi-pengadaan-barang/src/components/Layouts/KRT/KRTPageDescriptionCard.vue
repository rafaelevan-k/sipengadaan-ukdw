<template>
  <div class="-mx-4 -mt-4 border-b border-gray-200 bg-white px-5 py-4 md:-mx-6 md:-mt-6 lg:px-8">
    <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
      {{ description }}
    </p>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  description: string
}>()
</script>
