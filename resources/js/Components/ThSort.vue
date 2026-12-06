<script setup>
import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-vue-next'

defineProps({
  label: String,
  column: String,
  sortKey: String,
  sortDir: String,
  align: { type: String, default: 'left' },
})
defineEmits(['sort'])
</script>

<template>
  <th scope="col" class="whitespace-nowrap px-3 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500" :class="align === 'right' ? 'text-right' : 'text-left'">
    <button type="button" class="inline-flex items-center gap-1 rounded hover:text-[#1265D8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1265D8]" :class="align === 'right' ? 'ml-auto' : ''" @click="$emit('sort', column)">
      {{ label }}
      <ArrowUp v-if="sortKey === column && sortDir === 'asc'" :size="12" />
      <ArrowDown v-else-if="sortKey === column" :size="12" />
      <ArrowUpDown v-else :size="12" class="opacity-40" />
    </button>
  </th>
</template>
