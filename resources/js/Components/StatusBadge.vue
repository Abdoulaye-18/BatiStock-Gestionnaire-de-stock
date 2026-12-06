<script setup>
defineProps({
  label: String,
  type: { type: String, default: 'gray' },
})

const styles = {
  success: 'bg-emerald-50 text-emerald-700 border border-emerald-200',
  danger:  'bg-red-50 text-red-700 border border-red-200',
  warning: 'bg-orange-50 text-orange-700 border border-orange-200',
  info:    'bg-[#EAF3FF] text-[#1265D8] border border-blue-200',
  purple:  'bg-violet-50 text-violet-700 border border-violet-200',
  gray:    'bg-slate-50 text-slate-600 border border-slate-200',
}
</script>

<template>
  <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium" :class="styles[type] ?? styles.gray">
    {{ label }}
  </span>
</template>
