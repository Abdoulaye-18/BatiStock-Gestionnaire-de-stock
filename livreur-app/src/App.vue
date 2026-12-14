<script setup>
import { computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { WifiOff, CloudUpload, TriangleAlert } from 'lucide-vue-next'
import { etat, demarrerSurveillance, synchroniser, estConnecte } from './store'
import BarreMenu from './components/BarreMenu.vue'

const route = useRoute()
const router = useRouter()

const avecMenu = computed(() => !!route.meta.menu)

onMounted(() => { if (estConnecte()) demarrerSurveillance() })
</script>

<template>
  <div class="mx-auto flex min-h-full max-w-md flex-col bg-fond">
    <!-- Bandeaux d'état -->
    <div v-if="estConnecte()" class="zone-haute sticky top-0 z-40">
      <div v-if="!etat.enLigne" class="flex items-center gap-2 bg-amber-500 px-4 py-2 text-xs font-medium text-white">
        <WifiOff :size="14" /> Hors ligne : vos actions seront envoyées au retour du réseau.
      </div>
      <button v-if="etat.enAttente.length" @click="synchroniser"
        class="flex w-full items-center gap-2 bg-azur px-4 py-2 text-left text-xs font-medium text-white">
        <CloudUpload :size="14" />
        {{ etat.enAttente.length }} action(s) en attente d'envoi
        <span class="ml-auto underline">{{ etat.synchroEnCours ? 'Envoi…' : 'Envoyer' }}</span>
      </button>
      <button v-if="etat.conflits.length" @click="router.push({ name: 'profil' })"
        class="flex w-full items-center gap-2 bg-red-600 px-4 py-2 text-left text-xs font-medium text-white">
        <TriangleAlert :size="14" /> {{ etat.conflits.length }} action(s) refusée(s) par le serveur
        <span class="ml-auto underline">Voir</span>
      </button>
    </div>

    <main class="flex-1" :class="avecMenu ? 'pb-24' : ''">
      <router-view />
    </main>

    <BarreMenu v-if="avecMenu" />
  </div>
</template>