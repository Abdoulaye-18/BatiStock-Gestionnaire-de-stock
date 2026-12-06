<script setup>
import { onMounted, ref } from 'vue'

const model = defineModel({ required: true })
const input = ref(null)

onMounted(() => {
  if (input.value?.hasAttribute('autofocus')) input.value.focus()
})

defineExpose({ focus: () => input.value?.focus() })
</script>

<template>
  <input
    ref="input"
    v-model="model"
    class="min-h-11 rounded-xl border-slate-200 text-sm text-[#172B4D] shadow-sm placeholder:text-slate-400 focus:border-[#1265D8] focus:ring-4 focus:ring-blue-100"
  />
</template>
