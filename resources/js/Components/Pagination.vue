<script setup>
import { Link } from '@inertiajs/vue3'
defineProps({ page: Object })
</script>

<template>
  <div class="flex items-center justify-between pt-4 text-sm text-[#64748B]">
    <span class="text-xs">
      <span class="font-medium text-[#172B4D]">{{ page.total }}</span> résultat(s) ·
      page <span class="font-medium text-[#172B4D]">{{ page.current_page }}</span> / {{ page.last_page }}
    </span>
    <div class="flex gap-2">
      <Link v-if="page.prev_page_url" :href="page.prev_page_url" preserve-scroll
        class="rounded-xl border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-[#172B4D] shadow-sm transition hover:bg-[#EAF3FF] hover:border-[#1265D8] hover:text-[#1265D8]">
        ← Précédent
      </Link>
      <Link v-if="page.next_page_url" :href="page.next_page_url" preserve-scroll
        class="rounded-xl border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-[#172B4D] shadow-sm transition hover:bg-[#EAF3FF] hover:border-[#1265D8] hover:text-[#1265D8]">
        Suivant →
      </Link>
    </div>
  </div>
</template>
