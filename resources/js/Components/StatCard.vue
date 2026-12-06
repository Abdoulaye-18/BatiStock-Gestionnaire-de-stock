<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
  title: String,
  value: [String, Number],
  subtitle: String,
  icon: Object,
  color: { type: String, default: 'blue' },
  href: String,
})

const accent = {
  blue:   { bar: 'bg-[#1265D8]',    icon: 'bg-[#EAF3FF] text-[#1265D8]',    tint: 'from-[#EAF3FF]/60', ring: 'hover:ring-[#1265D8]/20' },
  green:  { bar: 'bg-emerald-500',  icon: 'bg-emerald-50 text-emerald-600',  tint: 'from-emerald-50/60', ring: 'hover:ring-emerald-500/20' },
  orange: { bar: 'bg-orange-400',   icon: 'bg-orange-50 text-orange-600',    tint: 'from-orange-50/60', ring: 'hover:ring-orange-400/20' },
  red:    { bar: 'bg-red-500',      icon: 'bg-red-50 text-red-600',          tint: 'from-red-50/60', ring: 'hover:ring-red-500/20' },
  purple: { bar: 'bg-violet-500',   icon: 'bg-violet-50 text-violet-600',    tint: 'from-violet-50/60', ring: 'hover:ring-violet-500/20' },
}

const c = (color) => accent[color] ?? accent.blue
</script>

<template>
  <component :is="href ? Link : 'div'" :href="href"
    class="group relative overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm transition-all duration-200"
    :class="[href ? 'hover:-translate-y-1 hover:shadow-lg ' + c(color).ring + ' hover:ring-2' : '']">

    <!-- Barre colorée en haut -->
    <div class="absolute inset-x-0 top-0 h-1 rounded-t-2xl" :class="c(color).bar"></div>

    <!-- Fond dégradé subtil -->
    <div class="absolute inset-0 bg-gradient-to-br opacity-40" :class="c(color).tint + ' to-transparent'"></div>

    <!-- Contenu -->
    <div class="relative flex items-center gap-4 px-5 py-5">
      <!-- Icône -->
      <div class="flex h-13 w-13 shrink-0 items-center justify-center rounded-2xl transition-transform duration-200 group-hover:scale-110"
           style="height:3.25rem;width:3.25rem"
           :class="c(color).icon">
        <component :is="icon" :size="23" />
      </div>

      <!-- Texte -->
      <div class="min-w-0 flex-1">
        <p class="truncate text-[11px] font-semibold uppercase tracking-widest text-[#64748B]">{{ title }}</p>
        <p class="mt-0.5 text-3xl font-bold leading-none text-[#102A4C]">{{ value }}</p>
        <p v-if="subtitle" class="mt-1 truncate text-xs text-[#94a3b8]">{{ subtitle }}</p>
      </div>
    </div>
  </component>
</template>
