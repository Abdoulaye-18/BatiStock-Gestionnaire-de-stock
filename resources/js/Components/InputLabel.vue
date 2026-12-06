<script setup>
defineProps({ value: { type: String } })
</script>

<template>
  <label class="block text-xs font-semibold uppercase tracking-wide text-[#64748B]">
    <span v-if="value">{{ value }}</span>
    <span v-else><slot /></span>
  </label>
</template>
