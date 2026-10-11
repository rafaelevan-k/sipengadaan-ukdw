<script setup lang="ts">
defineProps<{ name: keyof typeof paths }>()

const paths = {
  accounts:
    'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
  unit: 'M3 21h18M5 21V5l7-3 7 3v16M9 21v-4h6v4M8 8h1m6 0h1M8 12h1m6 0h1',
  shield: 'M12 3 3 7v5c0 5 9 9 9 9s9-4 9-9V7l-9-4Zm-4 9 3 3 5-6',
  key: 'M15.5 7.5a5 5 0 1 1-3 9L8 21H4v-4l4.5-4.5a5 5 0 0 1 7-5ZM16 11h.01',
  merge: 'M4 4v4a4 4 0 0 0 4 4h12M4 20v-4a4 4 0 0 1 4-4m8-4 4 4-4 4',
  search: 'M21 21l-5-5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z',
  plus: 'M12 5v14M5 12h14',
  edit: 'm16 3 5 5-12 12H4v-5L16 3Zm-3 3 5 5',
  arrow: 'M4 12h16m-6-6 6 6-6 6',
  close: 'm6 6 12 12M6 18 18 6',
  check: 'm5 12 4 4L19 6',
  copy: 'M9 9h12v12H9V9ZM5 15H3V3h12v2',
  mail: 'M3 5h18v14H3V5Zm0 0 9 7 9-7',
  menu: 'M4 6h16M4 12h16M4 18h16',
  refresh: 'M20 7v5h-5M4 17v-5h5M5 8a8 8 0 0 1 13-3l2 3M4 16l2 3a8 8 0 0 0 13-3',
}
</script>

<template>
  <svg
    class="sa-icon"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
  >
    <path :d="paths[name]" />
  </svg>
</template>
