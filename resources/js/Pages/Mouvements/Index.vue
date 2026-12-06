<script setup>
import { ref, reactive, watch, computed, onMounted } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import { ArrowDownToLine, ArrowUpFromLine, SlidersHorizontal, ArrowLeftRight, Search } from 'lucide-vue-next'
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
  mouvements: Object, filtres: Object, articles: Array,
  entrepots: Array, fournisseurs: Array, stocks: Array, peutModifier: Boolean,
})

const types = {
  entree:          ['Entrée', 'success'],
  sortie:          ['Sortie', 'danger'],
  ajustement:      ['Ajustement', 'warning'],
  transfert_sortie:['Transfert −', 'purple'],
  transfert_entree:['Transfert +', 'purple'],
}

const f = reactive({
  q:          props.filtres?.q ?? '',
  type:       props.filtres?.type ?? '',
  entrepot_id:props.filtres?.entrepot_id ?? '',
  date_debut: props.filtres?.date_debut ?? '',
  date_fin:   props.filtres?.date_fin ?? '',
})
let timer
watch(f, () => {
  clearTimeout(timer)
  timer = setTimeout(() => router.get(route('mouvements.index'), { ...f }, { preserveState: true, replace: true }), 300)
})

const modes = {
  entree:    { titre: 'Nouvelle entrée',      motif: 'Réception de marchandises', icon: ArrowDownToLine, cls: 'btn-movement-entry' },
  sortie:    { titre: 'Nouvelle sortie',      motif: '',                          icon: ArrowUpFromLine, cls: 'btn-movement-exit' },
  ajustement:{ titre: 'Ajustement de stock', motif: '',                           icon: SlidersHorizontal, cls: 'btn-movement-adjustment' },
  transfert: { titre: 'Transfert entre dépôts', motif: 'Transfert entre dépôts', icon: ArrowLeftRight, cls: 'btn-movement-transfer' },
}

const show = ref(false)
const mode = ref('entree')
const form = useForm({ article_id: '', entrepot_id: '', entrepot_destination_id: '', quantite: '', fournisseur_id: '', motif: '' })

function ouvrir(m) {
  mode.value = m; form.reset(); form.clearErrors(); form.motif = modes[m].motif; show.value = true
}

function submit() {
  form.post(route(`mouvements.${mode.value}`), {
    preserveScroll: true,
    onSuccess: () => { show.value = false; form.reset() },
  })
}

const articleChoisi = computed(() => props.articles.find((a) => a.id === form.article_id))
const disponible = computed(() => {
  if (!form.article_id || !form.entrepot_id) return null
  const s = props.stocks.find((x) => x.article_id === form.article_id && x.entrepot_id === form.entrepot_id)
  return s ? s.quantite : 0
})
const signe = (q) => (q > 0 ? `+${q}` : `${q}`)

onMounted(() => {
  const m = new URLSearchParams(window.location.search).get('ouvrir')
  if (props.peutModifier && modes[m]) {
    ouvrir(m)
    window.history.replaceState(window.history.state, '', window.location.pathname)
  }
})
</script>

<template>
  <Head title="Mouvements" />
  <AppLayout>
    <!-- En-tête -->
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-[#102A4C]">Mouvements de stock</h1>
        <p class="text-sm text-[#64748B]">Historique des entrées, sorties, ajustements et transferts</p>
      </div>
      <div v-if="peutModifier" class="flex flex-wrap gap-2">
        <button v-for="(m, key) in modes" :key="key" @click="ouvrir(key)"
          class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition"
          :class="m.cls">
          <component :is="m.icon" :size="15" />
          {{ m.titre.replace('Nouvelle ', '').replace('Nouveau ', '') }}
        </button>
      </div>
    </div>

    <!-- Filtres -->
    <div class="mb-4 flex flex-wrap gap-3">
      <div class="relative">
        <Search :size="15" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="f.q" placeholder="Article…"
          class="rounded-xl border border-[#E2E8F0] bg-white py-2.5 pl-9 pr-4 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none focus:ring-2 focus:ring-blue-100" />
      </div>
      <select v-model="f.type"
        class="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none">
        <option value="">Tous les types</option>
        <option v-for="(t, key) in types" :key="key" :value="key">{{ t[0] }}</option>
      </select>
      <select v-model="f.entrepot_id"
        class="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none">
        <option value="">Tous les dépôts</option>
        <option v-for="e in entrepots" :key="e.id" :value="e.id">{{ e.nom }}</option>
      </select>
      <input type="date" v-model="f.date_debut"
        class="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none" />
      <input type="date" v-model="f.date_fin"
        class="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none" />
    </div>

    <!-- Tableau -->
    <div class="overflow-x-auto rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-[#E2E8F0] bg-[#F5F8FC]">
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Date</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Type</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Article</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Dépôt</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Quantité</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Motif</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Utilisateur</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Détail</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E2E8F0]">
          <tr v-for="m in mouvements.data" :key="m.id" class="transition hover:bg-[#F5F8FC]">
            <td class="whitespace-nowrap px-4 py-3 text-xs text-[#64748B]">{{ m.date }}</td>
            <td class="px-4 py-3"><StatusBadge :label="types[m.type][0]" :type="types[m.type][1]" /></td>
            <td class="px-4 py-3">
              <p class="font-medium text-[#172B4D]">{{ m.article }}</p>
              <p class="font-mono text-xs text-[#64748B]">{{ m.reference }}</p>
            </td>
            <td class="px-4 py-3 text-[#64748B]">{{ m.entrepot }}</td>
            <td class="px-4 py-3 font-semibold" :class="m.quantite > 0 ? 'text-emerald-600' : 'text-red-600'">
              {{ signe(m.quantite) }} {{ m.unite }}
            </td>
            <td class="px-4 py-3 text-[#64748B]">{{ m.motif }}</td>
            <td class="px-4 py-3 text-[#64748B]">{{ m.utilisateur }}</td>
            <td class="px-4 py-3 text-xs text-[#64748B]">
              <span v-if="m.fournisseur">{{ m.fournisseur }}</span>
              <span v-else-if="m.transfert">Transfert #{{ m.transfert }}</span>
              <span v-else-if="m.origine">Livraison {{ m.origine }}</span>
              <span v-else class="text-slate-400">—</span>
            </td>
          </tr>
          <tr v-if="!mouvements.data.length">
            <td colspan="8" class="px-4 py-10 text-center text-sm text-[#64748B]">Aucun mouvement.</td>
          </tr>
        </tbody>
      </table>
      <div class="border-t border-[#E2E8F0] px-4">
        <Pagination :page="mouvements" />
      </div>
    </div>

    <!-- Modal saisie mouvement -->
    <Modal :show="show" max-width="lg" @close="show = false">
      <form @submit.prevent="submit" class="p-6">
        <h2 class="mb-5 text-base font-semibold text-[#102A4C]">{{ modes[mode].titre }}</h2>

        <div class="space-y-4">
          <div>
            <InputLabel for="article" value="Article" />
            <select id="article" v-model="form.article_id"
              class="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:ring-2 focus:ring-blue-100">
              <option value="">Choisir…</option>
              <option v-for="a in articles" :key="a.id" :value="a.id">{{ a.label }}</option>
            </select>
            <InputError class="mt-1" :message="form.errors.article_id" />
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <InputLabel for="depot" :value="mode === 'transfert' ? 'Dépôt source' : 'Dépôt'" />
              <select id="depot" v-model="form.entrepot_id"
                class="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:ring-2 focus:ring-blue-100">
                <option value="">Choisir…</option>
                <option v-for="e in entrepots" :key="e.id" :value="e.id">{{ e.nom }}</option>
              </select>
              <InputError class="mt-1" :message="form.errors.entrepot_id" />
            </div>

            <div v-if="mode === 'transfert'">
              <InputLabel for="destination" value="Dépôt destination" />
              <select id="destination" v-model="form.entrepot_destination_id"
                class="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:ring-2 focus:ring-blue-100">
                <option value="">Choisir…</option>
                <option v-for="e in entrepots" :key="e.id" :value="e.id">{{ e.nom }}</option>
              </select>
              <InputError class="mt-1" :message="form.errors.entrepot_destination_id" />
            </div>

            <div v-if="mode === 'entree'">
              <InputLabel for="fournisseur" value="Fournisseur (optionnel)" />
              <select id="fournisseur" v-model="form.fournisseur_id"
                class="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:ring-2 focus:ring-blue-100">
                <option value="">Aucun</option>
                <option v-for="fo in fournisseurs" :key="fo.id" :value="fo.id">{{ fo.nom }}</option>
              </select>
            </div>
          </div>

          <div>
            <InputLabel for="quantite" :value="mode === 'ajustement' ? 'Quantité (+ ajouter, − retirer)' : 'Quantité'" />
            <TextInput id="quantite" type="number" :min="mode === 'ajustement' ? undefined : 1" v-model="form.quantite" class="mt-1 block w-full" />
            <p v-if="disponible !== null && mode !== 'entree'"
              class="mt-1.5 inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs"
              :class="disponible < Number(form.quantite) ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'">
              Disponible dans ce dépôt : <strong>{{ disponible }} {{ articleChoisi?.unite }}</strong>
            </p>
            <InputError class="mt-1" :message="form.errors.quantite" />
          </div>

          <div>
            <InputLabel for="motif" value="Motif (obligatoire)" />
            <TextInput id="motif" v-model="form.motif" class="mt-1 block w-full" />
            <InputError class="mt-1" :message="form.errors.motif" />
          </div>
        </div>

        <div class="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" @click="show = false">Annuler</SecondaryButton>
          <PrimaryButton :disabled="form.processing">
            {{ form.processing ? 'Enregistrement…' : 'Valider' }}
          </PrimaryButton>
        </div>
      </form>
    </Modal>
  </AppLayout>
</template>
