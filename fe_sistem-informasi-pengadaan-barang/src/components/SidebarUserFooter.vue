<template>
  <div class="p-3 shrink-0 bg-black/15 border-t border-[#15301c]">
    <div class="flex items-center gap-2.5">
      <div class="w-8 h-8 bg-[#1e4a2a] border border-[#3b7d4c] flex items-center justify-center shrink-0 font-bold text-[#F7C85C] text-[11px] rounded-sm">
        {{ initials }}
      </div>
      <div class="overflow-hidden">
        <p class="text-[11px] font-semibold text-white truncate">Login sbg. {{ roleName }}</p>
        <p class="text-[9px] text-slate-400 truncate">Akses: {{ accessDesc }}</p>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  initials: {
    type: String,
    required: true
  },
  roleName: {
    type: String,
    required: true
  },
  accessDesc: {
    type: String,
    required: true
  }
})
</script>
