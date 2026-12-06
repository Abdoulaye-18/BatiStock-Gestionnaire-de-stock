<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import { Plus, Eye, Trash2, Check, X, PackageCheck } from 'lucide-vue-next'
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
  demandes: Object,
  statut: String,
  statuts: Object,
  chantiers: Array,
  articles: Array,
  moiId: Number,
  peutCreer: Boolean,
  peutDecider: Boolean,
  peutPreparer: Boolean,
})

const badges = {
  en_attente: 'warning',
  approuvee: 'success',
  refusee: 'danger',
  en_preparation: 'info',
  partiellement_satisfaite: 'purple',
  satisfaite: 'success',
}

// ----- Filtre -----
const filtre = ref(props.statut ?? '')
watch(filtre, (v) => router.get(route('demandes.index'), { statut: v }, { preserveState: true, replace: true }))

// ----- Création -----
const showCreate = ref(false)
const form = useForm({
  chantier_id: '',
  motif: '',
  date_souhaitee: '',
  lignes: [{ article_id: '', quantite: 1 }],
})

function ouvrirCreation() {
  form.reset()
  form.clearErrors()
  showCreate.value = true
}
const ajouterLigne = () => form.lignes.push({ article_id: '', quantite: 1 })
const retirerLigne = (i) => form.lignes.length > 1 && form.lignes.splice(i, 1)
const uniteDe = (id) => props.articles.find((a) => a.id === id)?.unite ?? ''

function soumettre() {
  form.post(route('demandes.store'), {
    preserveScroll: true,
    onSuccess: () => { showCreate.value = false; form.reset() },
  })
}

// ----- Détail et décisions -----
const detailId = ref(null)
const detail = computed(() => props.demandes.data.find((d) => d.id === detailId.value))
const refus = ref('')
const montrerRefus = ref(false)
const erreurAction = ref('')

function ouvrirDetail(d) {
  detailId.value = d.id
  refus.value = ''
  montrerRefus.value = false
  erreurAction.value = ''
}
function fermerDetail() { detailId.value = null }

function agir(action, data = {}) {
  erreurAction.value = ''
  router.patch(route(`demandes.${action}`, detail.value.id), data, {
    preserveScroll: true,
    onSuccess: fermerDetail,
    onError: (e) => (erreurAction.value = e.statut ?? e.motif_refus ?? 'Action impossible.'),
  })
}

onMounted(() => {
  if (props.peutCreer && new URLSearchParams(window.location.search).get('ouvrir') === 'nouvelle') {
    ouvrirCreation()
    window.history.replaceState(window.history.state, '', window.location.pathname)
  }
})
</script>

<template>
  <Head title="Demandes" />
  <AppLayout>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-[#102A4C]">Demandes de matériaux</h1>
        <p class="text-sm text-[#64748B]">Demandes d'approvisionnement en matériaux</p>
      </div>
      <button v-if="peutCreer" @click="ouvrirCreation"
        class="btn-gradient inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold">
        <Plus :size="15" /> Nouvelle demande
      </button>
    </div>

    <select v-model="filtre"
      class="mb-4 rounded-xl border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none">
      <option value="">Tous les statuts</option>
      <option v-for="(label, key) in statuts" :key="key" :value="key">{{ label }}</option>
    </select>

    <div class="overflow-x-auto rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-[#E2E8F0] bg-[#F5F8FC]">
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">N°</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Chantier</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Demandeur</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Souhaitée le</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Articles</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Statut</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-[#64748B]">Détail</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E2E8F0]">
          <tr v-for="d in demandes.data" :key="d.id" class="transition hover:bg-[#F5F8FC]">
            <td class="px-4 py-3 font-mono text-xs text-[#64748B]">{{ d.numero }}</td>
            <td class="px-4 py-3 font-medium text-[#172B4D]">{{ d.chantier }}</td>
            <td class="px-4 py-3 text-[#64748B]">{{ d.demandeur }}</td>
            <td class="px-4 py-3 text-[#64748B]">{{ d.date_souhaitee ?? '-' }}</td>
            <td class="px-4 py-3 text-[#172B4D]">{{ d.lignes.length }}</td>
            <td class="px-4 py-3"><StatusBadge :label="statuts[d.statut]" :type="badges[d.statut]" /></td>
            <td class="px-4 py-3 text-right">
              <button @click="ouvrirDetail(d)"
                title="Voir le détail" class="rounded-lg border border-[#D7E3F3] bg-[#F3F8FF] p-1.5 text-[#315A8F] shadow-sm transition hover:border-[#1265D8] hover:bg-[#EAF3FF] hover:text-[#0D4FAF] hover:shadow-md">
                <Eye :size="16" />
              </button>
            </td>
          </tr>
          <tr v-if="!demandes.data.length">
            <td colspan="7" class="px-4 py-10 text-center text-sm text-[#64748B]">Aucune demande.</td>
          </tr>
        </tbody>
      </table>
      <div class="border-t border-[#E2E8F0] px-4">
        <Pagination :page="demandes" />
      </div>
    </div>

    <!-- Détail -->
    <Modal :show="!!detail" max-width="2xl" @close="fermerDetail">
      <div v-if="detail" class="space-y-4 p-6">
        <div class="flex items-start justify-between">
          <div>
            <h2 class="text-lg font-semibold text-blue-950">Demande {{ detail.numero }}</h2>
            <p class="text-sm text-slate-500">{{ detail.chantier }} · par {{ detail.demandeur }} · le {{ detail.creee_le }}</p>
          </div>
          <StatusBadge :label="statuts[detail.statut]" :type="badges[detail.statut]" />
        </div>

        <p class="text-sm"><span class="font-medium">Motif :</span> {{ detail.motif }}</p>
        <p v-if="detail.validateur" class="text-sm"><span class="font-medium">Traitée par :</span> {{ detail.validateur }}</p>
        <p v-if="detail.motif_refus" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">
          <span class="font-medium">Motif du refus :</span> {{ detail.motif_refus }}
        </p>

        <table class="w-full text-left text-sm">
          <thead class="text-slate-500">
            <tr>
              <th class="py-2 font-medium">Article</th>
              <th class="py-2 font-medium">Demandé</th>
              <th class="py-2 font-medium">Servi</th>
              <th v-if="detail.lignes[0]?.disponible !== null" class="py-2 font-medium">En stock</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="l in detail.lignes" :key="l.id" class="border-t border-slate-100">
              <td class="py-2">
                <p class="font-medium">{{ l.article }}</p>
                <p class="font-mono text-xs text-slate-400">{{ l.reference }}</p>
              </td>
              <td class="py-2">{{ l.quantite }} {{ l.unite }}</td>
              <td class="py-2">{{ l.quantite_servie }} {{ l.unite }}</td>
              <td v-if="l.disponible !== null" class="py-2"
                :class="l.disponible < l.quantite - l.quantite_servie ? 'font-semibold text-red-600' : 'text-emerald-600'">
                {{ l.disponible }} {{ l.unite }}
              </td>
            </tr>
          </tbody>
        </table>

        <p v-if="erreurAction" class="rounded-lg bg-red-100 p-3 text-sm text-red-800">{{ erreurAction }}</p>

        <!-- Décision du responsable de contrôle -->
        <div v-if="detail.statut === 'en_attente' && peutDecider && detail.demandeur_id !== moiId" class="space-y-3">
          <div v-if="montrerRefus">
            <InputLabel for="refus" value="Motif du refus (obligatoire)" />
            <TextInput id="refus" v-model="refus" class="mt-1 block w-full" />
          </div>
          <div class="flex justify-end gap-3">
            <template v-if="!montrerRefus">
              <button @click="montrerRefus = true"
                class="flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                <X :size="16" /> Refuser
              </button>
              <button @click="agir('approuver')"
                class="flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                <Check :size="16" /> Approuver
              </button>
            </template>
            <template v-else>
              <SecondaryButton @click="montrerRefus = false">Retour</SecondaryButton>
              <button @click="agir('refuser', { motif_refus: refus })"
                class="rounded-xl bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                Confirmer le refus
              </button>
            </template>
          </div>
        </div>

        <!-- Préparation par le gestionnaire -->
        <div v-if="detail.statut === 'approuvee' && peutPreparer" class="flex justify-end">
          <button @click="agir('preparer')"
            class="btn-gradient flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-medium">
            <PackageCheck :size="16" /> Passer en préparation
          </button>
        </div>

        <div class="flex justify-end">
          <SecondaryButton @click="fermerDetail">Fermer</SecondaryButton>
        </div>
      </div>
    </Modal>

    <!-- Création -->
    <Modal :show="showCreate" max-width="2xl" @close="showCreate = false">
      <form @submit.prevent="soumettre" class="space-y-4 p-6">
        <h2 class="text-lg font-semibold text-blue-950">Nouvelle demande de matériaux</h2>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <InputLabel for="chantier" value="Chantier" />
            <select id="chantier" v-model="form.chantier_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">
              <option value="">Choisir...</option>
              <option v-for="c in chantiers" :key="c.id" :value="c.id">{{ c.nom }}</option>
            </select>
            <InputError class="mt-1" :message="form.errors.chantier_id" />
          </div>
          <div>
            <InputLabel for="date" value="Date souhaitée (optionnel)" />
            <TextInput id="date" type="date" v-model="form.date_souhaitee" class="mt-1 block w-full" />
            <InputError class="mt-1" :message="form.errors.date_souhaitee" />
          </div>
        </div>

        <div>
          <InputLabel for="motif" value="Motif" />
          <TextInput id="motif" v-model="form.motif" class="mt-1 block w-full" placeholder="Ex. : coulage des fondations" />
          <InputError class="mt-1" :message="form.errors.motif" />
        </div>

        <div>
          <InputLabel value="Matériaux demandés" />
          <div v-for="(l, i) in form.lignes" :key="i" class="mt-2">
            <div class="flex items-center gap-2">
              <select v-model="l.article_id" class="block flex-1 rounded-md border-gray-300 text-sm shadow-sm">
                <option value="">Article...</option>
                <option v-for="a in articles" :key="a.id" :value="a.id">{{ a.label }}</option>
              </select>
              <input type="number" min="1" v-model="l.quantite" class="w-24 rounded-md border-gray-300 text-sm shadow-sm" />
              <span class="w-14 text-xs text-slate-500">{{ uniteDe(l.article_id) }}</span>
              <button type="button" @click="retirerLigne(i)" class="text-slate-400 hover:text-red-600"><Trash2 :size="16" /></button>
            </div>
            <InputError class="mt-1" :message="form.errors[`lignes.${i}.article_id`] ?? form.errors[`lignes.${i}.quantite`]" />
          </div>
          <InputError class="mt-1" :message="form.errors.lignes" />
          <button type="button" @click="ajouterLigne" class="mt-3 text-sm font-medium text-blue-600 hover:underline">+ Ajouter un article</button>
        </div>

        <div class="flex justify-end gap-3 pt-2">
          <SecondaryButton type="button" @click="showCreate = false">Annuler</SecondaryButton>
          <PrimaryButton :disabled="form.processing">Soumettre la demande</PrimaryButton>
        </div>
      </form>
    </Modal>
  </AppLayout>
</template>
