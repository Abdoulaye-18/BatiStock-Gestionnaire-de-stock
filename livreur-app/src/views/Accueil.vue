<script setup>
import { computed, ref } from 'vue'
import { RefreshCw, PackageOpen } from 'lucide-vue-next'
import { etat, rafraichir, STATUTS_ACTIFS, STATUTS_TERMINES } from '../store'
import { aujourdhui, dateLongue, heure } from '../utils'
import CarteLivraison from '../components/CarteLivraison.vue'

const onglet = ref('aujourdhui')

const actives = computed(() =>
  etat.livraisons
    .filter((l) => STATUTS_ACTIFS.includes(l.statut))
    .sort((a, b) => (a.statut === 'en_cours' ? -1 : 0) - (b.statut === 'en_cours' ? -1 : 0) || a.date_prevue.localeCompare(b.date_prevue) || a.id - b.id),
)
const duJour = computed(() => actives.value.filter((l) => l.date_prevue <= aujourdhui()))
const aVenir = computed(() => actives.value.filter((l) => l.date_prevue > aujourdhui()))
const terminees = computed(() =>
  etat.livraisons.filter((l) => STATUTS_TERMINES.includes(l.statut)).sort((a, b) => (b.terminee_le ?? '').localeCompare(a.terminee_le ?? '')),
)

const liste = computed(() => ({ aujourdhui: duJour.value, avenir: aVenir.value, terminees: terminees.value })[onglet.value])

const terminesAujourdhui = computed(() => terminees.value.filter((l) => (l.terminee_le ?? '').slice(0, 10) === aujourdhui()).length)

const onglets = computed(() => [
  { id: 'aujourdhui', libelle: "Aujourd'hui", n: duJour.value.length },
  { id: 'avenir', libelle: 'À venir', n: aVenir.value.length },
  { id: 'terminees', libelle: 'Terminées', n: terminees.value.length },
])

const vide = {
  aujourdhui: 'Aucune livraison à faire aujourd\'hui.',
  avenir: 'Aucune livraison à venir.',
  terminees: 'Aucune livraison terminée pour le moment.',
}
</script>

<template>
  <div>
    <header class="degrade zone-haute rounded-b-[2.25rem] px-5 pb-16 pt-7 text-white">
      <div class="flex items-start justify-between">
        <div>
          <p class="text-xs font-medium capitalize tracking-wide text-blue-100">{{ dateLongue(aujourdhui()) }}</p>
          <h1 class="mt-2 text-[1.65rem] font-bold tracking-tight">Bonjour {{ etat.utilisateur?.nom?.split(' ')[0] }} <span aria-hidden="true">👋</span></h1>
          <p class="mt-1 text-sm text-blue-100/90">Votre journée de livraison</p>
        </div>
        <button @click="rafraichir" class="rounded-2xl border border-white/15 bg-white/10 p-3 shadow-inner transition active:scale-90" aria-label="Actualiser">
          <RefreshCw :size="18" :class="etat.chargement ? 'animate-spin' : ''" />
        </button>
      </div>
      <p v-if="etat.synchroLe" class="mt-3 text-xs text-blue-200">Mis à jour à {{ heure(etat.synchroLe) }}</p>
    </header>

    <section class="-mt-10 px-5">
      <div class="grid grid-cols-3 gap-3">
        <div class="carte p-3.5 text-center">
          <p class="text-2xl font-bold tracking-tight text-azur">{{ duJour.length }}</p>
          <p class="mt-0.5 text-[11px] font-semibold text-doux">À faire</p>
        </div>
        <div class="carte p-3.5 text-center">
          <p class="text-2xl font-bold tracking-tight text-[#6D28D9]">{{ etat.livraisons.filter((l) => l.statut === 'en_cours').length }}</p>
          <p class="mt-0.5 text-[11px] font-semibold text-doux">En cours</p>
        </div>
        <div class="carte p-3.5 text-center">
          <p class="text-2xl font-bold tracking-tight text-emerald-600">{{ terminesAujourdhui }}</p>
          <p class="mt-0.5 text-[11px] font-semibold text-doux">Terminées</p>
        </div>
      </div>

      <div class="mt-6 grid grid-cols-3 gap-1 rounded-2xl border border-slate-200/80 bg-white/80 p-1 shadow-sm">
        <button v-for="o in onglets" :key="o.id" @click="onglet = o.id"
          class="rounded-xl px-1.5 py-3 text-[11px] font-semibold transition sm:text-xs"
          :class="onglet === o.id ? 'degrade text-white shadow' : 'text-doux'">
          {{ o.libelle }}
          <span v-if="o.n" class="ml-1 rounded-full px-1.5 py-0.5 text-[10px]" :class="onglet === o.id ? 'bg-white/25' : 'bg-ciel text-azur'">{{ o.n }}</span>
        </button>
      </div>

      <div class="mt-4 space-y-3.5">
        <CarteLivraison v-for="l in liste" :key="l.id" :livraison="l" />

        <div v-if="!liste.length" class="carte flex flex-col items-center gap-3 px-6 py-12 text-center text-doux">
          <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ciel text-azur"><PackageOpen :size="28" /></span>
          <p class="max-w-[230px] text-sm leading-5">{{ vide[onglet] }}</p>
        </div>
      </div>
    </section>
  </div>
</template>
