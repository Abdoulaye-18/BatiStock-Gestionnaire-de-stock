<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { Bell, BellOff, CheckCheck } from 'lucide-vue-next'
import { etat, rafraichir, toutLire } from '../store'
import { dateCourte, heure } from '../utils'

const router = useRouter()

onMounted(rafraichir)

function ouvrir(n) {
  if (n.livraison_id) router.push({ name: 'livraison', params: { id: n.livraison_id } })
}
</script>

<template>
  <div>
    <header class="degrade zone-haute rounded-b-[2.25rem] px-5 pb-12 pt-7 text-white">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight">Alertes</h1>
          <p class="mt-1 text-sm text-blue-100">Les dernières informations sur vos livraisons</p>
        </div>
        <button v-if="etat.notifications.non_lues" @click="toutLire" class="flex h-10 w-10 items-center justify-center rounded-2xl border border-white/15 bg-white/10" aria-label="Tout marquer comme lu">
          <CheckCheck :size="18" />
        </button>
      </div>
    </header>

    <div class="-mt-6 space-y-3.5 px-5 pb-6">
      <button v-for="n in etat.notifications.data" :key="n.id" @click="ouvrir(n)" class="carte tap-feedback flex w-full gap-3.5 p-4 text-left sm:p-5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl" :class="n.lu ? 'bg-slate-100 text-slate-500' : 'bg-ciel text-azur'">
          <Bell :size="18" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="flex items-start justify-between gap-3">
            <span class="text-sm" :class="n.lu ? 'font-medium text-doux' : 'font-bold text-marine'">{{ n.titre }}</span>
            <span v-if="!n.lu" class="mt-1 h-2 w-2 shrink-0 rounded-full bg-azur ring-4 ring-ciel"></span>
          </span>
          <span class="mt-1 block text-sm leading-5 text-doux">{{ n.message }}</span>
          <span class="mt-3 block text-[11px] font-medium text-slate-400">{{ dateCourte(n.date) }} · {{ heure(n.date) }}</span>
        </span>
      </button>

      <div v-if="!etat.notifications.data.length" class="carte flex flex-col items-center gap-3 px-6 py-12 text-center text-doux">
        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ciel text-azur"><BellOff :size="26" /></span>
        <p class="text-sm">Aucune alerte pour le moment.</p>
      </div>
    </div>
  </div>
</template>
