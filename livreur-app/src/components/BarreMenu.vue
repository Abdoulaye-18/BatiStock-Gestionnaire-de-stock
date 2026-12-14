<script setup>
import { Truck, Bell, User } from 'lucide-vue-next'
import { etat } from '../store'

const onglets = [
  { nom: 'accueil', libelle: 'Livraisons', icone: Truck },
  { nom: 'notifications', libelle: 'Alertes', icone: Bell },
  { nom: 'profil', libelle: 'Profil', icone: User },
]
</script>

<template>
  <nav class="zone-basse fixed bottom-0 left-1/2 z-30 w-full max-w-md -translate-x-1/2 border-t border-slate-200/70 bg-white/95 px-3 pt-2 backdrop-blur-xl">
    <ul class="grid grid-cols-3 gap-2">
      <li v-for="o in onglets" :key="o.nom">
        <router-link :to="{ name: o.nom }"
          class="relative flex min-h-14 flex-col items-center justify-center gap-1 rounded-2xl py-1.5 text-[11px] font-semibold transition"
          :class="$route.name === o.nom ? 'bg-ciel text-azur' : 'text-doux'">
          <span class="relative">
            <component :is="o.icone" :size="21" :stroke-width="$route.name === o.nom ? 2.4 : 1.8" />
            <span v-if="o.nom === 'notifications' && etat.notifications.non_lues"
              class="absolute -right-2 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
              {{ etat.notifications.non_lues }}
            </span>
          </span>
          {{ o.libelle }}
        </router-link>
      </li>
    </ul>
  </nav>
</template>
