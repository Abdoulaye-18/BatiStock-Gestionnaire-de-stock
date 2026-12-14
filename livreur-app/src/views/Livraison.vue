<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  ChevronLeft, MapPin, Phone, Navigation, Package, Play, CheckCircle2, TriangleAlert, CalendarClock,
  Camera, Hourglass, CloudUpload, Undo2, Check,
} from 'lucide-vue-next'
import { etat, livraisonParId, executer, ajouterPreuve, estEnAttente, rafraichir } from '../store'
import { aujourdhui, compresserImage, dateCourte, dateLongue, heure } from '../utils'
import StatutBadge from '../components/StatutBadge.vue'
import FeuilleMotif from '../components/FeuilleMotif.vue'

const props = defineProps({ id: String })
const router = useRouter()

const l = computed(() => livraisonParId(props.id))
const feuille = ref(null) // 'echec' | 'report'
const entreeFichier = ref(null)

onMounted(() => { if (!l.value) rafraichir() })

const enAttente = computed(() => estEnAttente(props.id))
const termine = computed(() => ['livree', 'partiellement_livree', 'echouee'].includes(l.value?.statut))

const etapes = computed(() => {
  const x = l.value
  if (!x) return []
  const finie = termine.value
  return [
    { libelle: 'Planifiée', fait: true },
    { libelle: 'Chargée', fait: x.chargee },
    { libelle: 'En route', fait: ['en_cours'].includes(x.statut) || finie },
    { libelle: x.statut === 'reportee' ? 'Reportée' : 'Terminée', fait: finie || x.statut === 'reportee' },
  ]
})

// Pourquoi on ne peut pas démarrer maintenant (fonctionne aussi hors ligne)
const blocage = computed(() => {
  const x = l.value
  if (!x || x.statut !== 'planifiee' || !x.chargee) return null
  if (x.date_prevue > aujourdhui()) return `Le départ sera possible à partir du ${dateCourte(x.date_prevue)}.`
  const autre = etat.livraisons.find((y) => y.statut === 'en_cours' && y.id !== x.id)
  if (autre) return `Terminez d'abord la livraison ${autre.numero}, déjà en cours.`
  return null
})
const totalPrevu = computed(() => l.value?.lignes.reduce((s, x) => s + x.qte_prevue, 0) ?? 0)
const totalLivre = computed(() => l.value?.lignes.reduce((s, x) => s + (x.qte_livree ?? 0), 0) ?? 0)

const demarrer = () => executer(l.value, 'demarrer')

function envoyerEchec(motif) {
  feuille.value = null
  executer(l.value, 'echec', { motif })
}

function envoyerReport(motif) {
  feuille.value = null
  executer(l.value, 'reporter', { motif })
  router.replace({ name: 'accueil' })
}

async function photoChoisie(e) {
  const fichier = e.target.files?.[0]
  e.target.value = ''
  if (fichier) await ajouterPreuve(l.value, await compresserImage(fichier))
}

const appeler = computed(() => l.value?.telephone_destinataire ? `tel:${l.value.telephone_destinataire.replace(/\s/g, '')}` : null)
</script>

<template>
  <div v-if="l" class="pb-10">
    <header class="degrade zone-haute rounded-b-[2rem] px-5 pb-14 pt-6 text-white">
      <button @click="router.back()" class="mb-3 flex items-center gap-1 text-sm text-blue-100"><ChevronLeft :size="18" /> Retour</button>
      <div class="flex items-start justify-between gap-3">
        <div>
          <p class="text-sm text-blue-200">{{ l.numero }} · {{ l.type }}</p>
          <h1 class="mt-1 text-2xl font-bold">{{ l.destinataire }}</h1>
        </div>
        <StatutBadge :statut="l.statut" class="!bg-white" />
      </div>
      <p v-if="enAttente" class="mt-3 flex items-center gap-1.5 text-xs font-medium text-blue-100"><CloudUpload :size="14" /> Modifications en attente d'envoi</p>
    </header>

    <div class="-mt-8 space-y-4 px-5">
      <!-- Progression -->
      <div class="carte p-4 shadow-md">
        <ol class="flex items-center">
          <template v-for="(e, i) in etapes" :key="e.libelle">
            <li class="flex flex-col items-center gap-1.5 text-center">
              <span class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold"
                :class="e.fait ? 'bg-azur text-white' : 'bg-slate-100 text-slate-400'">
                <Check v-if="e.fait" :size="14" /><template v-else>{{ i + 1 }}</template>
              </span>
              <span class="text-[10px] font-medium" :class="e.fait ? 'text-marine' : 'text-slate-400'">{{ e.libelle }}</span>
            </li>
            <li v-if="i < etapes.length - 1" class="mx-1 mb-5 h-0.5 flex-1" :class="etapes[i + 1].fait ? 'bg-azur' : 'bg-slate-200'"></li>
          </template>
        </ol>
      </div>

      <!-- Destination -->
      <div class="carte space-y-3 p-4">
        <p class="flex items-start gap-2 text-sm text-encre"><MapPin :size="18" class="mt-0.5 shrink-0 text-azur" /> {{ l.adresse_destination }}</p>
        <p class="text-xs text-doux">Prévue le {{ dateLongue(l.date_prevue) }}<span v-if="l.vehicule"> · {{ l.vehicule.immatriculation }}</span></p>
        <div class="grid grid-cols-2 gap-3">
          <a :href="l.itineraire_url" target="_blank" rel="noopener" class="btn btn-clair !py-3 text-sm"><Navigation :size="16" /> Itinéraire</a>
          <a v-if="appeler" :href="appeler" class="btn btn-clair !py-3 text-sm"><Phone :size="16" /> Appeler</a>
          <span v-else class="btn btn-clair !py-3 text-sm opacity-40"><Phone :size="16" /> Pas de numéro</span>
        </div>
      </div>

      <!-- Articles -->
      <div class="carte p-4">
        <p class="mb-3 flex items-center gap-2 text-sm font-semibold text-marine"><Package :size="16" /> Articles à livrer</p>
        <ul class="divide-y divide-trait">
          <li v-for="x in l.lignes" :key="x.id" class="flex items-center justify-between gap-3 py-2.5">
            <div class="min-w-0">
              <p class="truncate text-sm font-medium text-encre">{{ x.article }}</p>
              <p class="text-xs text-doux">{{ x.reference }}</p>
              <p v-if="x.motif_ecart" class="mt-0.5 text-xs text-orange-600">Écart : {{ x.motif_ecart }}</p>
            </div>
            <div class="shrink-0 text-right">
              <p class="text-base font-bold text-marine">{{ termine ? x.qte_livree : x.qte_prevue }}<span class="text-xs font-medium text-doux"> {{ x.unite }}</span></p>
              <p v-if="termine && x.qte_livree !== x.qte_prevue" class="text-xs text-doux">sur {{ x.qte_prevue }}</p>
            </div>
          </li>
        </ul>
      </div>

      <!-- État et actions -->
      <div v-if="l.statut === 'planifiee' && !l.chargee" class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800">
        <Hourglass :size="20" class="mt-0.5 shrink-0" />
        <div>
          <p class="font-semibold">En attente du chargement</p>
          <p class="mt-0.5 text-xs">Le gestionnaire doit valider le chargement avant que vous puissiez démarrer. Vous serez notifié.</p>
        </div>
      </div>

      <div v-if="blocage" class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800">
        <Hourglass :size="20" class="mt-0.5 shrink-0" />
        <p class="font-semibold">{{ blocage }}</p>
      </div>
      <button v-if="l.peut_demarrer && !blocage" @click="demarrer" class="btn btn-primaire"><Play :size="20" /> Démarrer la livraison</button>
      
      <template v-if="l.peut_terminer">
        <router-link :to="{ name: 'terminer', params: { id: l.id } }" class="btn btn-succes"><CheckCircle2 :size="20" /> Terminer la livraison</router-link>
        <div class="grid grid-cols-2 gap-3">
          <button @click="feuille = 'echec'" class="btn btn-danger !py-3 text-sm"><TriangleAlert :size="16" /> Échec</button>
          <button @click="feuille = 'report'" class="btn btn-alerte !py-3 text-sm"><CalendarClock :size="16" /> Reporter</button>
        </div>
      </template>

      <button v-else-if="l.peut_reporter" @click="feuille = 'report'" class="btn btn-alerte !py-3 text-sm"><CalendarClock :size="16" /> Reporter</button>

      <div v-if="l.statut === 'reportee'" class="rounded-2xl bg-amber-50 p-4 text-sm text-amber-800">
        <p class="font-semibold">Livraison reportée</p>
        <p class="mt-0.5 text-xs">{{ l.observation }}. Le gestionnaire va la reprogrammer.</p>
      </div>

      <!-- Résultat -->
      <div v-if="termine" class="carte space-y-3 p-4">
        <p class="text-sm font-semibold text-marine">Résultat</p>
        <p class="text-sm text-encre">{{ totalLivre }} / {{ totalPrevu }} livré(s)<span v-if="l.terminee_le" class="text-doux"> · {{ heure(l.terminee_le) }}</span></p>
        <p v-if="l.receptionnaire" class="text-sm text-doux">Réceptionné par <span class="font-medium text-encre">{{ l.receptionnaire }}</span></p>
        <p v-if="l.observation" class="rounded-xl bg-slate-50 p-3 text-sm text-doux">{{ l.observation }}</p>
        <p v-if="l.retour_en_attente" class="flex items-start gap-2 rounded-xl bg-orange-50 p-3 text-xs text-orange-800">
          <Undo2 :size="16" class="mt-0.5 shrink-0" /> Rapportez le matériel non livré au dépôt : le gestionnaire enregistrera le retour en stock.
        </p>

        <img v-if="l.preuve_url" :src="l.preuve_url" alt="Preuve de livraison" class="w-full rounded-xl border border-trait object-cover" />

        <button v-else @click="entreeFichier.click()" class="btn btn-clair !py-3 text-sm"><Camera :size="16" /> Ajouter une photo de preuve</button>
        <input ref="entreeFichier" type="file" accept="image/*" capture="environment" class="hidden" @change="photoChoisie" />
      </div>
    </div>

    <FeuilleMotif v-if="feuille === 'echec'" titre="Signaler un échec" texte="Aucune quantité ne sera considérée comme livrée."
      bouton="Confirmer l'échec" style="btn-danger"
      :suggestions="['Client absent', 'Adresse introuvable', 'Livraison refusée', 'Accès impossible', 'Panne du véhicule']"
      @valider="envoyerEchec" @fermer="feuille = null" />

    <FeuilleMotif v-if="feuille === 'report'" titre="Reporter la livraison" texte="Le matériel reste chargé : le gestionnaire reprogrammera la livraison."
      bouton="Confirmer le report" style="btn-alerte"
      :suggestions="['Pluie', 'Client indisponible', 'Panne du véhicule', 'Retard de tournée', 'Demande du client']"
      @valider="envoyerReport" @fermer="feuille = null" />
  </div>

  <div v-else class="px-5 pt-20 text-center text-doux">
    <p v-if="etat.chargement">Chargement…</p>
    <template v-else>
      <p>Livraison introuvable.</p>
      <router-link :to="{ name: 'accueil' }" class="mt-3 inline-block text-azur underline">Retour aux livraisons</router-link>
    </template>
  </div>
</template>