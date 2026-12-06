<script setup>
import { ref, reactive, watch } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import { Plus, Pencil, Power, Search } from 'lucide-vue-next'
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
  articles: Object,
  filtres: Object,
  categories: Array,
  unites: Array,
  peutModifier: Boolean,
})

const f = reactive({
  q: props.filtres?.q ?? '',
  categorie_id: props.filtres?.categorie_id ?? '',
  statut: props.filtres?.statut ?? '',
})
let timer
watch(f, () => {
  clearTimeout(timer)
  timer = setTimeout(() => {
    router.get(route('articles.index'), { ...f }, { preserveState: true, replace: true })
  }, 300)
})

const statuts = {
  ok:      ['Normal', 'success'],
  faible:  ['Faible', 'warning'],
  rupture: ['Rupture', 'danger'],
}

const show = ref(false)
const editing = ref(null)
const form = useForm({ reference: '', nom: '', categorie_id: '', unite_id: '', prix_vente: '', seuil_alerte: 0 })

function openCreate() {
  editing.value = null; form.reset(); form.clearErrors(); show.value = true
}

function openEdit(a) {
  editing.value = a; form.clearErrors()
  form.reference = a.reference; form.nom = a.nom
  form.categorie_id = a.categorie_id; form.unite_id = a.unite_id
  form.prix_vente = a.prix_vente ?? ''; form.seuil_alerte = a.seuil_alerte
  show.value = true
}

function submit() {
  const opts = { preserveScroll: true, onSuccess: () => { show.value = false; form.reset() } }
  editing.value ? form.put(route('articles.update', editing.value.id), opts) : form.post(route('articles.store'), opts)
}

function basculer(a) {
  router.patch(route('articles.toggle', a.id), {}, { preserveScroll: true })
}
</script>

<template>
  <Head title="Articles" />
  <AppLayout>
    <!-- En-tête -->
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-[#102A4C]">Articles</h1>
        <p class="text-sm text-[#64748B]">Catalogue des matériaux</p>
      </div>
      <button v-if="peutModifier" @click="openCreate"
        class="btn-gradient inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold">
        <Plus :size="15" /> Nouvel article
      </button>
    </div>

    <!-- Filtres -->
    <div class="mb-4 flex flex-wrap gap-3">
      <div class="relative">
        <Search :size="15" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="f.q" placeholder="Nom ou référence…"
          class="rounded-xl border border-[#E2E8F0] bg-white py-2.5 pl-9 pr-4 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none focus:ring-2 focus:ring-blue-100" />
      </div>
      <select v-model="f.categorie_id"
        class="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none">
        <option value="">Toutes les catégories</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.nom }}</option>
      </select>
      <select v-model="f.statut"
        class="rounded-xl border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none">
        <option value="">Tous les stocks</option>
        <option value="faible">Sous le seuil</option>
      </select>
    </div>

    <!-- Tableau -->
    <div class="overflow-x-auto rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-[#E2E8F0] bg-[#F5F8FC]">
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Référence</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Article</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Catégorie</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Stock total</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Seuil</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Statut</th>
            <th v-if="peutModifier" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-[#64748B]">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E2E8F0]">
          <tr v-for="a in articles.data" :key="a.id"
            class="transition hover:bg-[#F5F8FC]" :class="{ 'opacity-50': !a.actif }">
            <td class="px-4 py-3 font-mono text-xs text-[#64748B]">{{ a.reference }}</td>
            <td class="px-4 py-3 font-medium text-[#172B4D]">{{ a.nom }}</td>
            <td class="px-4 py-3 text-[#64748B]">{{ a.categorie }}</td>
            <td class="px-4 py-3 text-[#172B4D]">{{ a.stock_total }} {{ a.unite }}</td>
            <td class="px-4 py-3 text-[#64748B]">{{ a.seuil_alerte }}</td>
            <td class="px-4 py-3">
              <StatusBadge v-if="!a.actif" label="Inactif" type="gray" />
              <StatusBadge v-else :label="statuts[a.statut][0]" :type="statuts[a.statut][1]" />
            </td>
            <td v-if="peutModifier" class="px-4 py-3">
              <div class="flex justify-end gap-1.5">
                <button @click="openEdit(a)" title="Modifier"
                  class="rounded-lg p-1.5 text-[#64748B] transition hover:bg-[#EAF3FF] hover:text-[#1265D8]">
                  <Pencil :size="15" />
                </button>
                <button @click="basculer(a)" :title="a.actif ? 'Désactiver' : 'Activer'"
                  class="rounded-lg p-1.5 text-[#64748B] transition hover:bg-orange-50 hover:text-orange-600">
                  <Power :size="15" />
                </button>
              </div>
            </td>
          </tr>
          <tr v-if="!articles.data.length">
            <td colspan="7" class="px-4 py-10 text-center text-sm text-[#64748B]">Aucun article.</td>
          </tr>
        </tbody>
      </table>
      <div class="border-t border-[#E2E8F0] px-4">
        <Pagination :page="articles" />
      </div>
    </div>

    <!-- Modal formulaire -->
    <Modal :show="show" max-width="lg" @close="show = false">
      <form @submit.prevent="submit" class="p-6">
        <h2 class="mb-5 text-base font-semibold text-[#102A4C]">
          {{ editing ? "Modifier l'article" : 'Nouvel article' }}
        </h2>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <InputLabel for="reference" value="Référence" />
            <TextInput id="reference" v-model="form.reference" class="mt-1 block w-full" />
            <InputError class="mt-1" :message="form.errors.reference" />
          </div>
          <div>
            <InputLabel for="nom" value="Nom" />
            <TextInput id="nom" v-model="form.nom" class="mt-1 block w-full" />
            <InputError class="mt-1" :message="form.errors.nom" />
          </div>
          <div>
            <InputLabel for="categorie_id" value="Catégorie" />
            <select id="categorie_id" v-model="form.categorie_id"
              class="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:ring-2 focus:ring-blue-100">
              <option value="">Choisir…</option>
              <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.nom }}</option>
            </select>
            <InputError class="mt-1" :message="form.errors.categorie_id" />
          </div>
          <div>
            <InputLabel for="unite_id" value="Unité" />
            <select id="unite_id" v-model="form.unite_id"
              class="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:ring-2 focus:ring-blue-100">
              <option value="">Choisir…</option>
              <option v-for="u in unites" :key="u.id" :value="u.id">{{ u.nom }}</option>
            </select>
            <InputError class="mt-1" :message="form.errors.unite_id" />
          </div>
          <div>
            <InputLabel for="seuil" value="Seuil d'alerte" />
            <TextInput id="seuil" type="number" min="0" v-model="form.seuil_alerte" class="mt-1 block w-full" />
            <InputError class="mt-1" :message="form.errors.seuil_alerte" />
          </div>
          <div>
            <InputLabel for="prix" value="Prix de vente (optionnel)" />
            <TextInput id="prix" type="number" min="0" step="0.01" v-model="form.prix_vente" class="mt-1 block w-full" />
            <InputError class="mt-1" :message="form.errors.prix_vente" />
          </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" @click="show = false">Annuler</SecondaryButton>
          <PrimaryButton :disabled="form.processing">
            {{ form.processing ? 'Enregistrement…' : 'Enregistrer' }}
          </PrimaryButton>
        </div>
      </form>
    </Modal>
  </AppLayout>
</template>
