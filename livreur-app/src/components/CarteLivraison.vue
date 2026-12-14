<script setup>
import { computed } from 'vue'
import { MapPin, Package, CalendarDays, CloudUpload } from 'lucide-vue-next'
import StatutBadge from './StatutBadge.vue'
import { estEnAttente } from '../store'
import { aujourdhui, dateCourte } from '../utils'

const props = defineProps({ livraison: Object })

const articles = computed(() => props.livraison.lignes.length)
const enRetard = computed(() => ['planifiee', 'reportee'].includes(props.livraison.statut) && props.livraison.date_prevue < aujourdhui())
</script>

<template>
  <router-link :to="{ name: 'livraison', params: { id: livraison.id } }" class="carte tap-feedback block p-4 sm:p-5">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-400">{{ livraison.numero }}</p>
        <p class="mt-1 text-base font-bold tracking-tight text-marine">{{ livraison.destinataire }}</p>
      </div>
      <StatutBadge :statut="livraison.statut" />
    </div>

    <p class="mt-3 flex items-start gap-2 text-sm leading-5 text-doux">
      <MapPin :size="16" class="mt-0.5 shrink-0 text-azur" /> {{ livraison.adresse_destination }}
    </p>

    <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-slate-100 pt-3 text-xs text-doux">
      <span class="flex items-center gap-1"><Package :size="13" /> {{ articles }} article{{ articles > 1 ? 's' : '' }}</span>
      <span class="flex items-center gap-1" :class="enRetard ? 'font-semibold text-red-600' : ''">
        <CalendarDays :size="13" /> {{ dateCourte(livraison.date_prevue) }}{{ enRetard ? ' · en retard' : '' }}
      </span>
      <span v-if="livraison.statut === 'planifiee'" class="font-semibold" :class="livraison.chargee ? 'text-emerald-600' : 'text-amber-600'">
        {{ livraison.chargee ? 'Chargement prêt' : 'En attente de chargement' }}
      </span>
      <span v-if="estEnAttente(livraison.id)" class="flex items-center gap-1 font-semibold text-azur">
        <CloudUpload :size="13" /> À envoyer
      </span>
    </div>
  </router-link>
</template>
