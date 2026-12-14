<script setup>
import { computed } from 'vue'
import { LIBELLES } from '../store'

const props = defineProps({ statut: String })

const styles = {
  planifiee: 'bg-[#EAF3FF] text-[#1265D8]',
  en_cours: 'bg-[#F1EBFF] text-[#6D28D9]',
  livree: 'bg-[#E3F7EE] text-[#047857]',
  partiellement_livree: 'bg-[#FFF1E3] text-[#C2410C]',
  echouee: 'bg-[#FDEBEB] text-[#B91C1C]',
  reportee: 'bg-[#FFF6D9] text-[#92400E]',
}

const classe = computed(() => styles[props.statut] ?? 'bg-slate-100 text-slate-600')
</script>

<template>
  <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold" :class="classe">
    {{ LIBELLES[statut] ?? statut }}
  </span>
</template>