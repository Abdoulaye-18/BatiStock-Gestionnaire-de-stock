<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { LogOut, Phone, Mail, KeyRound, TriangleAlert, Wifi, WifiOff, CloudUpload } from 'lucide-vue-next'
import { etat, deconnexion, changerDisponibilite, synchroniser, effacerConflits } from '../store'
import { ApiError, ReseauError } from '../api'
import { dateCourte, heure } from '../utils'

const router = useRouter()
const erreur = ref('')
const confirmerSortie = ref(false)

async function basculer() {
  erreur.value = ''

  try {
    await changerDisponibilite(!etat.utilisateur.disponible)
  } catch (e) {
    erreur.value = e instanceof ReseauError ? 'Connexion nécessaire pour changer votre disponibilité.' : e instanceof ApiError ? e.message : 'Erreur.'
  }
}

async function sortir() {
  if (etat.enAttente.length && !confirmerSortie.value) {
    await synchroniser()
    if (etat.enAttente.length) { confirmerSortie.value = true; return }
  }

  await deconnexion()
  router.replace({ name: 'connexion' })
}
</script>

<template>
  <div>
    <header class="degrade zone-haute rounded-b-[2.25rem] px-5 pb-14 pt-7 text-white">
      <p class="mb-5 text-xs font-semibold uppercase tracking-[0.16em] text-blue-100">Mon espace</p>
      <div class="flex items-center gap-4">
        <div class="flex h-[4.25rem] w-[4.25rem] items-center justify-center rounded-3xl border border-white/20 bg-white/15 text-2xl font-bold shadow-inner">{{ etat.utilisateur?.nom?.[0] }}</div>
        <div>
          <h1 class="text-xl font-bold tracking-tight">{{ etat.utilisateur?.nom }}</h1>
          <p class="mt-1 text-sm text-blue-100">Livreur</p>
        </div>
      </div>
    </header>

    <div class="-mt-8 space-y-4 px-5 pb-6">
      <div class="carte divide-y divide-slate-100 p-4">
        <p class="flex items-center gap-3 py-2 text-sm"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-ciel text-azur"><Mail :size="16" /></span><span class="min-w-0 break-all">{{ etat.utilisateur?.email }}</span></p>
        <p v-if="etat.utilisateur?.telephone" class="flex items-center gap-3 py-2 text-sm"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-ciel text-azur"><Phone :size="16" /></span>{{ etat.utilisateur.telephone }}</p>
      </div>

      <div class="carte p-4">
        <div class="flex items-center justify-between gap-3">
          <div>
            <p class="text-sm font-semibold text-marine">Disponibilité</p>
            <p class="mt-1 max-w-[220px] text-xs leading-5 text-doux">{{ etat.utilisateur?.disponible ? 'Le gestionnaire peut vous affecter des livraisons.' : 'Vous n\'apparaissez pas dans les affectations.' }}</p>
          </div>
          <button @click="basculer" class="relative h-8 w-14 shrink-0 rounded-full transition" :class="etat.utilisateur?.disponible ? 'bg-emerald-500' : 'bg-slate-300'" role="switch" :aria-checked="etat.utilisateur?.disponible">
            <span class="absolute top-1 h-6 w-6 rounded-full bg-white shadow transition-all" :class="etat.utilisateur?.disponible ? 'left-7' : 'left-1'"></span>
          </button>
        </div>
        <p v-if="erreur" class="erreur mt-3">{{ erreur }}</p>
      </div>

      <div class="carte p-4 text-sm">
        <div class="flex items-center gap-3">
          <span class="flex h-10 w-10 items-center justify-center rounded-2xl" :class="etat.enLigne ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600'"><Wifi v-if="etat.enLigne" :size="19" /><WifiOff v-else :size="19" /></span>
          <div>
            <p class="font-semibold text-marine">Synchronisation</p>
            <p class="mt-0.5 text-xs font-medium" :class="etat.enLigne ? 'text-emerald-700' : 'text-amber-700'">{{ etat.enLigne ? 'Connecté' : 'Hors ligne' }}</p>
          </div>
        </div>
        <p v-if="etat.synchroLe" class="mt-3 text-xs text-doux">Dernière mise à jour à {{ heure(etat.synchroLe) }}</p>
        <p class="mt-1 flex items-center gap-2 text-doux"><CloudUpload :size="15" />{{ etat.enAttente.length }} action(s) en attente d'envoi</p>
        <button v-if="etat.enAttente.length" @click="synchroniser" class="mt-3 text-sm font-semibold text-azur">Envoyer maintenant →</button>
      </div>

      <div v-if="etat.conflits.length" class="carte space-y-3 border-red-200 p-4">
        <p class="flex items-center gap-2 text-sm font-semibold text-red-700"><TriangleAlert :size="16" /> Actions refusées par le serveur</p>
        <ul class="space-y-2">
          <li v-for="c in etat.conflits" :key="c.id" class="rounded-xl bg-red-50 p-3 text-xs text-red-800">
            <p class="font-semibold">{{ c.numero }} · {{ c.action }} · {{ dateCourte(c.date) }} {{ heure(c.date) }}</p>
            <p class="mt-0.5">{{ c.message }}</p>
          </li>
        </ul>
        <button @click="effacerConflits" class="text-xs font-semibold text-red-700 underline">Effacer cette liste</button>
      </div>

      <router-link :to="{ name: 'mot-de-passe' }" class="btn btn-clair !py-3.5 text-sm"><KeyRound :size="16" /> Changer mon mot de passe</router-link>

      <div v-if="confirmerSortie" class="rounded-2xl bg-amber-50 p-4 text-sm text-amber-800">
        {{ etat.enAttente.length }} action(s) n'ont pas pu être envoyées et seront perdues. Reconnectez-vous au réseau pour les envoyer, ou déconnectez-vous quand même.
      </div>

      <button @click="sortir" class="btn btn-danger"><LogOut :size="18" /> {{ confirmerSortie ? 'Se déconnecter quand même' : 'Se déconnecter' }}</button>
    </div>
  </div>
</template>
