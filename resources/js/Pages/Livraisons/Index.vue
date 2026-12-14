<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import { Plus, Eye, Trash2, Search, PackageCheck, Pencil, Truck, Undo2, CalendarClock } from 'lucide-vue-next'
import AppLayout from '@/Layouts/AppLayout.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import Pagination from '@/Components/Pagination.vue'
import Modal from '@/Components/Modal.vue'
import TextInput from '@/Components/TextInput.vue'
import InputLabel from '@/Components/InputLabel.vue'
import InputError from '@/Components/InputError.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

const props = defineProps({
  livraisons: Object,
  filtres: Object,
  statuts: Object,
  sources: Array,
  livreurs: Array,
  vehicules: Array,
  occupations: Array,
  entrepots: Array,
  stocks: Array,
  peutModifier: Boolean,
})

const badges = {
  planifiee: 'purple',
  en_cours: 'info',
  livree: 'success',
  partiellement_livree: 'warning',
  echouee: 'danger',
  reportee: 'warning',
}

const selectClasse = 'mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm'

// ----- Filtres -----
const f = reactive({ q: props.filtres?.q ?? '', statut: props.filtres?.statut ?? '' })
let timer
watch(f, () => {
  clearTimeout(timer)
  timer = setTimeout(() => {
    router.get(route('livraisons.index'), { ...f }, { preserveState: true, replace: true })
  }, 300)
})

// ----- Planification -----
const showForm = ref(false)
const form = useForm({
  source: '',
  livreur_id: '',
  vehicule_id: '',
  adresse_destination: '',
  date_prevue: '',
  observation: '',
  lignes: [],
})

const sourceChoisie = computed(() => props.sources.find((s) => `${s.type}-${s.id}` === form.source))

const stockDe = (articleId, entrepotId) =>
  props.stocks.find((s) => s.article_id === articleId && s.entrepot_id === entrepotId)?.quantite ?? 0

function meilleurDepot(articleId) {
  const rows = props.stocks.filter((s) => s.article_id === articleId).sort((a, b) => b.quantite - a.quantite)
  return rows[0]?.entrepot_id ?? ''
}

/** Nombre de livraisons déjà prévues ce jour-là pour ce livreur ou ce véhicule (information, pas un blocage). */
function charge(champ, id, date) {
  if (!id || !date) return 0
  return props.occupations.filter((o) => o[champ] === id && o.date === date).length
}

function ouvrirPlanification() {
  form.reset()
  form.clearErrors()
  showForm.value = true
}

function choisirSource() {
  const s = sourceChoisie.value
  form.adresse_destination = s?.adresse ?? ''
  form.lignes = (s?.lignes ?? []).map((l) => ({
    article_id: l.article_id,
    article: l.article,
    unite: l.unite,
    restant: l.restant,
    entrepot_id: meilleurDepot(l.article_id),
    qte_prevue: l.restant,
  }))
}

const retirerLigne = (i) => form.lignes.splice(i, 1)

function planifier() {
  form
    .transform((d) => {
      const [type, id] = d.source.split('-')
      return {
        source_type: type,
        source_id: Number(id),
        livreur_id: d.livreur_id,
        vehicule_id: d.vehicule_id,
        adresse_destination: d.adresse_destination,
        date_prevue: d.date_prevue,
        observation: d.observation,
        lignes: d.lignes.map((l) => ({ article_id: l.article_id, entrepot_id: l.entrepot_id, qte_prevue: l.qte_prevue })),
      }
    })
    .post(route('livraisons.store'), {
      preserveScroll: true,
      onSuccess: () => { showForm.value = false; form.reset() },
    })
}

// ----- Détail, démarrage, réaffectation, confirmation de la remise -----
const detailId = ref(null)
const detail = computed(() => props.livraisons.data.find((l) => l.id === detailId.value))
const modeConfirmation = ref(false)
const modeReaffectation = ref(false)
const modeReprogrammation = ref(false)
const nouvelleDate = ref('')
const saisies = ref([])
const observation = ref('')
const erreurAction = ref('')
const reaffectation = reactive({ livreur_id: '', vehicule_id: '' })

function ouvrirDetail(l) {
  detailId.value = l.id
  modeConfirmation.value = false
  modeReaffectation.value = false
  modeReprogrammation.value = false
  erreurAction.value = ''
}
function fermerDetail() { detailId.value = null }

const surErreur = (e) => (erreurAction.value = Object.values(e)[0])


function charger() {
  erreurAction.value = ''
  router.patch(route('livraisons.charger', detail.value.id), {}, {
    preserveScroll: true,
    onSuccess: fermerDetail,
    onError: surErreur,
  })
}

function retournerEnStock() {
  erreurAction.value = ''
  router.patch(route('livraisons.retour-stock', detail.value.id), {}, {
    preserveScroll: true,
    onSuccess: fermerDetail,
    onError: surErreur,
  })
}

function ouvrirReprogrammation() {
  nouvelleDate.value = new Date().toISOString().slice(0, 10)
  erreurAction.value = ''
  modeReprogrammation.value = true
}

function reprogrammer() {
  erreurAction.value = ''
  router.patch(route('livraisons.reprogrammer', detail.value.id), { date_prevue: nouvelleDate.value }, {
    preserveScroll: true,
    onSuccess: () => { modeReprogrammation.value = false; fermerDetail() },
    onError: surErreur,
  })
}

// Options de réaffectation : les disponibles, plus l'affectation actuelle même si elle est devenue indisponible
const choixLivreurs = computed(() => {
  const liste = [...props.livreurs]
  const d = detail.value
  if (d?.livreur_id && !liste.some((x) => x.id === d.livreur_id)) {
    liste.push({ id: d.livreur_id, nom: `${d.livreur} (indisponible)` })
  }
  return liste
})

const choixVehicules = computed(() => {
  const liste = props.vehicules.map((v) => ({ id: v.id, label: `${v.immatriculation} (${v.type})` }))
  const d = detail.value
  if (d?.vehicule_id && !liste.some((x) => x.id === d.vehicule_id)) {
    liste.push({ id: d.vehicule_id, label: `${d.vehicule} (indisponible)` })
  }
  return liste
})

function ouvrirReaffectation() {
  reaffectation.livreur_id = detail.value.livreur_id ?? ''
  reaffectation.vehicule_id = detail.value.vehicule_id ?? ''
  erreurAction.value = ''
  modeReaffectation.value = true
}

function reaffecter() {
  erreurAction.value = ''
  router.patch(route('livraisons.reaffecter', detail.value.id), { ...reaffectation }, {
    preserveScroll: true,
    onSuccess: () => { modeReaffectation.value = false },
    onError: surErreur,
  })
}

function preparerConfirmation() {
  saisies.value = detail.value.lignes.map((l) => ({
    id: l.id, article: l.article, unite: l.unite, prevue: l.qte_prevue,
    disponible: l.disponible, entrepot: l.entrepot, qte_livree: l.qte_prevue, motif_ecart: '',
  }))
  observation.value = detail.value.observation ?? ''
  erreurAction.value = ''
  modeConfirmation.value = true
}

const resultat = computed(() => {
  const livre = saisies.value.reduce((s, l) => s + (Number(l.qte_livree) || 0), 0)
  const prevu = saisies.value.reduce((s, l) => s + l.prevue, 0)
  return livre === 0 ? 'Échouée' : livre >= prevu ? 'Livrée' : 'Partiellement livrée'
})

function confirmer() {
  erreurAction.value = ''
  router.patch(route('livraisons.confirmer', detail.value.id), {
    observation: observation.value,
    lignes: saisies.value.map((s) => ({
      id: s.id,
      qte_livree: s.qte_livree,
      motif_ecart: Number(s.qte_livree) < s.prevue ? s.motif_ecart : null,
    })),
  }, {
    preserveScroll: true,
    onSuccess: fermerDetail,
    onError: surErreur,
  })
}

const peutAgir = computed(() => props.peutModifier && ['planifiee', 'en_cours'].includes(detail.value?.statut))
const peutReaffecter = computed(() => props.peutModifier && detail.value?.statut === 'planifiee')

// Ouverture directe depuis le tableau de bord (?ouvrir=nouvelle)
onMounted(() => {
  if (props.peutModifier && new URLSearchParams(window.location.search).get('ouvrir') === 'nouvelle') {
    ouvrirPlanification()
    window.history.replaceState(window.history.state, '', window.location.pathname)
  }
})
</script>

<template>
  <Head title="Livraisons" />
  <AppLayout>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-[#102A4C]">Livraisons</h1>
        <p class="text-sm text-[#64748B]">Planification, suivi et confirmation des remises</p>
      </div>
      <button v-if="peutModifier" @click="ouvrirPlanification"
        class="btn-gradient inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold">
        <Plus :size="15" /> Planifier une livraison
      </button>
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
      <div class="relative">
        <Search :size="15" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="f.q" placeholder="N° ou adresse…"
          class="rounded-xl border border-[#E2E8F0] bg-white py-2.5 pl-9 pr-4 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none focus:ring-2 focus:ring-blue-100" />
      </div>
      <select v-model="f.statut"
        class="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none">
        <option value="">Tous les statuts</option>
        <option v-for="(label, key) in statuts" :key="key" :value="key">{{ label }}</option>
      </select>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-[#E2E8F0] bg-[#F5F8FC]">
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">N° livraison</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Origine</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Destinataire</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Date prévue</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Livreur</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Véhicule</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Statut</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-[#64748B]">Détail</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E2E8F0]">
          <tr v-for="l in livraisons.data" :key="l.id" class="transition hover:bg-[#F5F8FC]">
            <td class="px-4 py-3 font-mono text-xs text-[#64748B]">{{ l.numero }}</td>
            <td class="px-4 py-3 font-mono text-xs text-[#64748B]">{{ l.origine }}</td>
            <td class="px-4 py-3 font-medium text-[#172B4D]">{{ l.destinataire }}</td>
            <td class="px-4 py-3 text-[#64748B]">{{ l.date_prevue }}</td>
            <td class="px-4 py-3 text-[#64748B]">{{ l.livreur ?? '-' }}</td>
            <td class="px-4 py-3 text-xs text-[#64748B]">{{ l.vehicule ?? '-' }}</td>
            <td class="px-4 py-3"><StatusBadge :label="statuts[l.statut]" :type="badges[l.statut]" /></td>
            <td class="px-4 py-3 text-right">
              <button @click="ouvrirDetail(l)"
                title="Voir le détail" class="rounded-lg border border-[#D7E3F3] bg-[#F3F8FF] p-1.5 text-[#315A8F] shadow-sm transition hover:border-[#1265D8] hover:bg-[#EAF3FF] hover:text-[#0D4FAF] hover:shadow-md">
                <Eye :size="16" />
              </button>
            </td>
          </tr>
          <tr v-if="!livraisons.data.length">
            <td colspan="8" class="px-4 py-10 text-center text-sm text-[#64748B]">Aucune livraison.</td>
          </tr>
        </tbody>
      </table>
      <div class="border-t border-[#E2E8F0] px-4">
        <Pagination :page="livraisons" />
      </div>
    </div>

    <!-- Détail, réaffectation et confirmation -->
    <Modal :show="!!detail" max-width="2xl" @close="fermerDetail">
      <div v-if="detail" class="space-y-4 p-6">
        <div class="flex items-start justify-between">
          <div>
            <h2 class="text-lg font-semibold text-blue-950">Livraison {{ detail.numero }}</h2>
            <p class="text-sm text-slate-500">{{ detail.type }} {{ detail.origine }} · {{ detail.destinataire }}</p>
          </div>
          <StatusBadge :label="statuts[detail.statut]" :type="badges[detail.statut]" />
        </div>

        <div class="grid grid-cols-2 gap-2 text-sm">
          <p><span class="font-medium">Adresse :</span> {{ detail.adresse_destination }}</p>
          <p><span class="font-medium">Date prévue :</span> {{ detail.date_prevue }}</p>
          <p><span class="font-medium">Livreur :</span> {{ detail.livreur ?? '-' }}</p>
          <p><span class="font-medium">Véhicule :</span> {{ detail.vehicule ?? '-' }}</p>
          <p v-if="detail.date_effective"><span class="font-medium">Date effective :</span> {{ detail.date_effective }}</p>
          <p><span class="font-medium">Chargement :</span> {{ detail.chargee ? 'Validé (stock sorti)' : 'Non chargée' }}</p>
          <p v-if="detail.receptionnaire"><span class="font-medium">Réceptionné par :</span> {{ detail.receptionnaire }}</p>
          <p v-if="detail.preuve_url"><a :href="detail.preuve_url" target="_blank" class="font-medium text-blue-700 underline">Voir la photo de preuve</a></p>
        </div>
        <p v-if="detail.statut === 'planifiee' && !detail.chargee && !detail.chargement_possible" class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
          Le chargement pourra être validé à partir du {{ detail.date_prevue }}.
        </p>
        <p v-if="detail.statut === 'planifiee' && detail.chargee" class="rounded-lg bg-blue-50 p-3 text-sm text-blue-800">
          Chargement validé. En attente du démarrage par le livreur.
        </p>
        <p v-if="detail.retour_en_attente" class="rounded-lg bg-orange-50 p-3 text-sm text-orange-800">
          Des matériaux chargés n'ont pas été livrés : enregistrez leur retour en stock.
        </p>
        <p v-if="detail.observation" class="rounded-lg bg-slate-50 p-3 text-sm">{{ detail.observation }}</p>

        <!-- Réaffectation -->
        <div v-if="modeReaffectation" class="space-y-3 rounded-xl border border-slate-100 p-4">
          <p class="text-sm font-medium text-blue-950">Réaffecter la livraison</p>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <InputLabel for="r-livreur" value="Livreur" />
              <select id="r-livreur" v-model="reaffectation.livreur_id" :class="selectClasse">
                <option v-for="l in choixLivreurs" :key="l.id" :value="l.id">{{ l.nom }}</option>
              </select>
            </div>
            <div>
              <InputLabel for="r-vehicule" value="Véhicule" />
              <select id="r-vehicule" v-model="reaffectation.vehicule_id" :class="selectClasse">
                <option v-for="v in choixVehicules" :key="v.id" :value="v.id">{{ v.label }}</option>
              </select>
            </div>
          </div>
          <div class="flex justify-end gap-3">
            <SecondaryButton @click="modeReaffectation = false">Annuler</SecondaryButton>
            <PrimaryButton @click="reaffecter">Enregistrer</PrimaryButton>
          </div>
        </div>

        <!-- Reprogrammation -->
        <div v-if="modeReprogrammation" class="space-y-3 rounded-xl border border-slate-100 p-4">
          <p class="text-sm font-medium text-blue-950">Reprogrammer la livraison (même chargement)</p>
          <div>
            <InputLabel for="r-date" value="Nouvelle date" />
            <input id="r-date" type="date" v-model="nouvelleDate" :min="new Date().toISOString().slice(0, 10)" :class="selectClasse" />
          </div>
          <div class="flex justify-end gap-3">
            <SecondaryButton @click="modeReprogrammation = false">Annuler</SecondaryButton>
            <PrimaryButton @click="reprogrammer">Enregistrer</PrimaryButton>
          </div>
        </div>

        <!-- Lecture -->
        <table v-if="!modeConfirmation" class="w-full text-left text-sm">
          <thead class="text-slate-500">
            <tr>
              <th class="py-2 font-medium">Article</th>
              <th class="py-2 font-medium">Dépôt</th>
              <th class="py-2 font-medium">Prévu</th>
              <th class="py-2 font-medium">Livré</th>
              <th class="py-2 font-medium">Écart</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="l in detail.lignes" :key="l.id" class="border-t border-slate-100">
              <td class="py-2">
                <p class="font-medium">{{ l.article }}</p>
                <p class="font-mono text-xs text-slate-400">{{ l.reference }}</p>
              </td>
              <td class="py-2">{{ l.entrepot }}</td>
              <td class="py-2">{{ l.qte_prevue }} {{ l.unite }}</td>
              <td class="py-2">{{ l.qte_livree }} {{ l.unite }}</td>
              <td class="py-2 text-xs text-slate-500">{{ l.motif_ecart ?? '-' }}</td>
            </tr>
          </tbody>
        </table>

        <!-- Confirmation de la remise -->
        <div v-else class="space-y-3">
          <p class="text-sm text-slate-500">Saisis les quantités <strong>réellement remises</strong>. Le stock ne baissera que de ces quantités.</p>
          <div v-for="s in saisies" :key="s.id" class="rounded-xl border border-slate-100 p-3">
            <div class="flex items-center justify-between gap-3">
              <div>
                <p class="text-sm font-medium">{{ s.article }}</p>
                <p class="text-xs text-slate-400">Prévu : {{ s.prevue }} {{ s.unite }} · {{ s.entrepot }} (stock : {{ s.disponible }})</p>
              </div>
              <input type="number" min="0" :max="s.prevue" v-model="s.qte_livree"
                class="w-28 rounded-md border-gray-300 text-sm shadow-sm" />
            </div>
            <div v-if="Number(s.qte_livree) < s.prevue" class="mt-2">
              <TextInput v-model="s.motif_ecart" placeholder="Motif de l'écart (obligatoire)" class="block w-full" />
            </div>
          </div>
          <div>
            <InputLabel for="obs" value="Observation (optionnel)" />
            <TextInput id="obs" v-model="observation" class="mt-1 block w-full" />
          </div>
          <p class="text-sm">Résultat : <strong>{{ resultat }}</strong></p>
        </div>

        <p v-if="erreurAction" class="rounded-lg bg-red-100 p-3 text-sm text-red-800">{{ erreurAction }}</p>

        <div class="flex flex-wrap justify-end gap-3">
          <template v-if="peutAgir && !modeConfirmation">
            <button v-if="peutReaffecter && !modeReaffectation" @click="ouvrirReaffectation"
              class="flex items-center gap-2 rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">
              <Pencil :size="16" /> Réaffecter
            </button>
            <button v-if="detail.statut === 'planifiee' && !detail.chargee" @click="charger" :disabled="!detail.chargement_possible"
              class="flex items-center gap-2 rounded-xl bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50">
              <Truck :size="16" /> Valider le chargement
            </button>
            <button v-if="detail.statut === 'en_cours'" @click="preparerConfirmation"
              class="flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
              <PackageCheck :size="16" /> Confirmer la remise
            </button>
          </template>
          <template v-if="peutModifier && !modeConfirmation && !modeReprogrammation">
            <button v-if="detail.retour_en_attente || (detail.statut === 'reportee' && detail.chargee)" @click="retournerEnStock"
              class="flex items-center gap-2 rounded-xl bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700">
              <Undo2 :size="16" /> Retour en stock
            </button>
            <button v-if="detail.statut === 'reportee'" @click="ouvrirReprogrammation"
              class="flex items-center gap-2 rounded-xl bg-slate-600 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
              <CalendarClock :size="16" /> Reprogrammer
            </button>
          </template>
          <template v-if="modeConfirmation">
            <SecondaryButton @click="modeConfirmation = false">Retour</SecondaryButton>
            <button @click="confirmer"
              class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
              Valider la remise
            </button>
          </template>
          <SecondaryButton v-if="!modeConfirmation" @click="fermerDetail">Fermer</SecondaryButton>
        </div>
      </div>
    </Modal>

    <!-- Planification -->
    <Modal :show="showForm" max-width="2xl" @close="showForm = false">
      <form @submit.prevent="planifier" class="space-y-4 p-6">
        <h2 class="text-lg font-semibold text-blue-950">Planifier une livraison</h2>

        <p v-if="form.errors.statut" class="rounded-lg bg-red-100 p-3 text-sm text-red-800">{{ form.errors.statut }}</p>
        <p v-if="!sources.length" class="rounded-lg bg-orange-50 p-3 text-sm text-orange-800">
          Aucune commande ni demande « En préparation » avec des quantités restantes à livrer.
        </p>

        <div>
          <InputLabel for="source" value="Commande ou demande à livrer" />
          <select id="source" v-model="form.source" @change="choisirSource" :class="selectClasse">
            <option value="">Choisir...</option>
            <optgroup label="Commandes clients">
              <option v-for="s in sources.filter((x) => x.type === 'commande')" :key="`c${s.id}`" :value="`commande-${s.id}`">{{ s.label }}</option>
            </optgroup>
            <optgroup label="Demandes de chantier">
              <option v-for="s in sources.filter((x) => x.type === 'demande')" :key="`d${s.id}`" :value="`demande-${s.id}`">{{ s.label }}</option>
            </optgroup>
          </select>
          <InputError class="mt-1" :message="form.errors.source_id" />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
          <div>
            <InputLabel for="livreur" value="Livreur" />
            <select id="livreur" v-model="form.livreur_id" :class="selectClasse">
              <option value="">Choisir...</option>
              <option v-for="l in livreurs" :key="l.id" :value="l.id">{{ l.nom }}</option>
            </select>
            <InputError class="mt-1" :message="form.errors.livreur_id" />
            <p v-if="charge('livreur_id', form.livreur_id, form.date_prevue)" class="mt-1 text-xs text-orange-600">
              Déjà {{ charge('livreur_id', form.livreur_id, form.date_prevue) }} livraison(s) prévue(s) ce jour-là
            </p>
          </div>
          <div>
            <InputLabel for="vehicule" value="Véhicule" />
            <select id="vehicule" v-model="form.vehicule_id" :class="selectClasse">
              <option value="">Choisir...</option>
              <option v-for="v in vehicules" :key="v.id" :value="v.id">{{ v.immatriculation }} · {{ v.type }}</option>
            </select>
            <InputError class="mt-1" :message="form.errors.vehicule_id" />
            <p v-if="charge('vehicule_id', form.vehicule_id, form.date_prevue)" class="mt-1 text-xs text-orange-600">
              Déjà {{ charge('vehicule_id', form.vehicule_id, form.date_prevue) }} livraison(s) prévue(s) ce jour-là
            </p>
          </div>
          <div>
            <InputLabel for="date" value="Date prévue" />
            <TextInput id="date" type="date" v-model="form.date_prevue" class="mt-1 block w-full" />
            <InputError class="mt-1" :message="form.errors.date_prevue" />
          </div>
        </div>

        <div>
          <InputLabel for="adresse" value="Adresse de destination" />
          <TextInput id="adresse" v-model="form.adresse_destination" class="mt-1 block w-full" />
          <InputError class="mt-1" :message="form.errors.adresse_destination" />
        </div>

        <div v-if="form.lignes.length">
          <InputLabel value="Articles à livrer" />
          <div v-for="(l, i) in form.lignes" :key="l.article_id" class="mt-2 rounded-xl border border-slate-100 p-3">
            <div class="flex items-center gap-2">
              <div class="flex-1">
                <p class="text-sm font-medium">{{ l.article }}</p>
                <p class="text-xs text-slate-400">Reste à livrer : {{ l.restant }} {{ l.unite }}</p>
              </div>
              <select v-model="l.entrepot_id" class="w-44 rounded-md border-gray-300 text-sm shadow-sm">
                <option value="">Dépôt...</option>
                <option v-for="e in entrepots" :key="e.id" :value="e.id">{{ e.nom }}</option>
              </select>
              <input type="number" min="1" :max="l.restant" v-model="l.qte_prevue"
                class="w-24 rounded-md border-gray-300 text-sm shadow-sm" />
              <button type="button" @click="retirerLigne(i)" class="text-slate-400 hover:text-red-600"><Trash2 :size="16" /></button>
            </div>
            <p v-if="l.entrepot_id" class="mt-1 text-xs"
              :class="stockDe(l.article_id, l.entrepot_id) < l.qte_prevue ? 'text-red-600' : 'text-emerald-600'">
              Stock dans ce dépôt : {{ stockDe(l.article_id, l.entrepot_id) }} {{ l.unite }}
            </p>
            <InputError class="mt-1"
              :message="form.errors[`lignes.${i}.entrepot_id`] ?? form.errors[`lignes.${i}.qte_prevue`]" />
          </div>
          <InputError class="mt-1" :message="form.errors.lignes" />
        </div>

        <div class="flex justify-end gap-3 pt-2">
          <SecondaryButton type="button" @click="showForm = false">Annuler</SecondaryButton>
          <PrimaryButton :disabled="form.processing || !form.lignes.length">Planifier</PrimaryButton>
        </div>
      </form>
    </Modal>
  </AppLayout>
</template>
