<script setup>
import { Link } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'

defineProps({
  title: String,
  icon: Object,
  href: String,
  tone: { type: String, default: 'blue' },
})

const tones = {
  blue: 'bg-[#EAF3FF] text-[#1265D8]',
  red:  'bg-red-50 text-red-600',
  green:'bg-emerald-50 text-emerald-600',
}
</script>

<template>
  <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
    <header class="mb-4 flex items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div v-if="icon" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" :class="tones[tone] ?? tones.blue">
          <component :is="icon" :size="17" />
        </div>
        <h2 class="text-sm font-semibold text-[#102A4C]">{{ title }}</h2>
      </div>
      <Link v-if="href" :href="href"
        class="flex shrink-0 items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-medium text-[#1265D8] transition hover:bg-[#EAF3FF]">
        Voir tout <ArrowRight :size="12" />
      </Link>
    </header>
    <slot />
  </section>
</template>
