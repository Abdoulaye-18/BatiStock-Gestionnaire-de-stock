<script setup>
import { reactive, watch, computed } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { FileSpreadsheet, Download } from 'lucide-vue-next'
import AppLayout from '@/Layouts/AppLayout.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import Pagination from '@/Components/Pagination.vue'

const props = defineProps({
  type: String,
  filtres: Object,
  titre: String,
  colonnes: Array,
  lignes: Object,
  totaux: Array,
  options: Object,
})

const onglets = [
  { cle: 'stock', label: 'État des stocks' },
  { cle: 'mouvements', label: 'Mouvements' },
  { cle: 'consommation', label: 'Consommation' },
  { cle: 'clients', label: 'Livraisons par client' },
  { cle: 'chantiers', label: 'Chantiers' },
]

// Filtres proposés pour chaque rapport
const champs = {
  stock: ['article_id', 'categorie_id', 'entrepot_id', 'statut'],
  mouvements: ['periode', 'article_id', 'categorie_id', 'entrepot_id', 'type_mouvement'],
  consommation: ['periode', 'article_id', 'categorie_id', 'entrepot_id'],
  clients: ['periode', 'client_id', 'article_id', 'categorie_id', 'entrepot_id'],
  chantiers: ['periode', 'chantier_id', 'article_id', 'categorie_id', 'entrepot_id'],
}

const f = reactive({
  type: props.filtres?.type ?? 'stock',
  date_debut: props.filtres?.date_debut ?? '',
  date_fin: props.filtres?.date_fin ?? '',
  article_id: props.filtres?.article_id ?? '',
  categorie_id: props.filtres?.categorie_id ?? '',
  entrepot_id: props.filtres?.entrepot_id ?? '',
  client_id: props.filtres?.client_id ?? '',
  chantier_id: props.filtres?.chantier_id ?? '',
  type_mouvement: props.filtres?.type_mouvement ?? '',
  statut: props.filtres?.statut ?? '',
})

const visible = (champ) => champs[f.type].includes(champ)
const nettoyer = () => Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v !== null))

let timer
watch(f, () => {
  clearTimeout(timer)
  timer = setTimeout(() => {
    router.get(route('rapports.index'), nettoyer(), { preserveState: true, replace: true })
  }, 300)
})

function choisir(cle) {
  f.type = cle
  // Ces filtres ne s'appliquent qu'à certains rapports
  f.client_id = ''
  f.chantier_id = ''
  f.type_mouvement = ''
  f.statut = ''
}

const pad = (n) => String(n).padStart(2, '0')
const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`

function periode(mode) {
  if (mode === 'tout') {
    f.date_debut = ''
    f.date_fin = ''
    return
  }

  const fin = new Date()
  const debut = mode === 'mois' ? new Date(fin.getFullYear(), fin.getMonth(), 1) : new Date(Date.now() - 30 * 86400000)
  f.date_debut = iso(debut)
  f.date_fin = iso(fin)
}

const lienExport = computed(() => route('rapports.export', nettoyer()))

const nf = new Intl.NumberFormat('fr-FR')
const fcfa = (n) => `${nf.format(n)} FCFA`
const badgesStatut = { Normal: 'success', Faible: 'warning', Rupture: 'danger' }

function valeur(colonne, v) {
  if (v === null || v === undefined || v === '') return '-'
  if (colonne.type === 'montant') return fcfa(v)
  if (colonne.type === 'nombre') return colonne.cle === 'quantite' && v > 0 ? `+${nf.format(v)}` : nf.format(v)
  return v
}

function classe(colonne, v) {
  if (colonne.cle === 'quantite') return v > 0 ? 'font-semibold text-emerald-600' : 'font-semibold text-red-600'
  if (colonne.type !== 'texte') return 'whitespace-nowrap'
  return ''
}

const selectClasse = 'rounded-xl border border-[#E2E8F0] bg-white px-3 py-2.5 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none'
</script>

<template>
  <Head title="Rapports" />
  <AppLayout>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold text-[#102A4C]">Rapports</h1>
        <p class="text-sm text-[#64748B]">Consultez, filtrez et exportez vos données en CSV</p>
      </div>
      <a :href="lienExport"
        class="btn-gradient inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold">
        <Download :size="15" /> Exporter en CSV
      </a>
    </div>

    <!-- Onglets -->
    <div class="mb-4 flex flex-wrap gap-2">
      <button v-for="o in onglets" :key="o.cle" @click="choisir(o.cle)"
        class="rounded-xl px-4 py-2 text-sm font-medium transition"
        :class="f.type === o.cle
          ? 'btn-gradient text-white shadow-sm'
          : 'border border-[#E2E8F0] bg-white text-[#172B4D] hover:bg-[#EAF3FF]'">
        {{ o.label }}
      </button>
    </div>

    <!-- Filtres -->
    <div class="mb-4 flex flex-wrap items-center gap-3">
      <template v-if="visible('periode')">
        <input type="date" v-model="f.date_debut" :class="selectClasse" title="Du" />
        <input type="date" v-model="f.date_fin" :class="selectClasse" title="Au" />
        <button @click="periode('mois')" class="text-sm font-semibold text-[#1265D8] hover:underline">Ce mois</button>
        <button @click="periode('30j')" class="text-sm font-semibold text-[#1265D8] hover:underline">30 jours</button>
        <button @click="periode('tout')" class="text-sm font-semibold text-[#1265D8] hover:underline">Tout</button>
      </template>

      <select v-if="visible('article_id')" v-model="f.article_id" :class="selectClasse">
        <option value="">Tous les articles</option>
        <option v-for="a in options.articles" :key="a.id" :value="a.id">{{ a.label }}</option>
      </select>
      <select v-if="visible('categorie_id')" v-model="f.categorie_id" :class="selectClasse">
        <option value="">Toutes les catégories</option>
        <option v-for="c in options.categories" :key="c.id" :value="c.id">{{ c.nom }}</option>
      </select>
      <select v-if="visible('entrepot_id')" v-model="f.entrepot_id" :class="selectClasse">
        <option value="">Tous les dépôts</option>
        <option v-for="e in options.entrepots" :key="e.id" :value="e.id">{{ e.nom }}</option>
      </select>
      <select v-if="visible('client_id')" v-model="f.client_id" :class="selectClasse">
        <option value="">Tous les clients</option>
        <option v-for="c in options.clients" :key="c.id" :value="c.id">{{ c.nom }}</option>
      </select>
      <select v-if="visible('chantier_id')" v-model="f.chantier_id" :class="selectClasse">
        <option value="">Tous les chantiers</option>
        <option v-for="c in options.chantiers" :key="c.id" :value="c.id">{{ c.nom }}</option>
      </select>
      <select v-if="visible('type_mouvement')" v-model="f.type_mouvement" :class="selectClasse">
        <option value="">Tous les types</option>
        <option v-for="t in options.types_mouvement" :key="t.value" :value="t.value">{{ t.label }}</option>
      </select>
      <select v-if="visible('statut')" v-model="f.statut" :class="selectClasse">
        <option value="">Tous les statuts</option>
        <option value="normal">Normal</option>
        <option value="faible">Faible</option>
        <option value="rupture">Rupture</option>
      </select>
    </div>

    <!-- Tableau -->
    <div class="rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
      <div class="flex items-center gap-2 border-b border-[#E2E8F0] px-4 py-3">
        <FileSpreadsheet :size="17" class="text-[#1265D8]" />
        <h2 class="text-sm font-semibold text-[#102A4C]">{{ titre }}</h2>
        <span class="text-xs text-[#64748B]">· {{ lignes.total }} ligne(s)</span>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-[#E2E8F0] bg-[#F5F8FC]">
              <th v-for="c in colonnes" :key="c.cle"
                class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]"
                :class="c.type !== 'texte' ? 'text-right' : ''">
                {{ c.label }}
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#E2E8F0]">
            <tr v-for="(l, i) in lignes.data" :key="i" class="transition hover:bg-[#F5F8FC]">
              <td v-for="c in colonnes" :key="c.cle" class="px-4 py-3 text-[#172B4D]"
                :class="[c.type !== 'texte' ? 'text-right' : '', classe(c, l[c.cle])]">
                <StatusBadge v-if="c.cle === 'statut'" :label="l[c.cle]" :type="badgesStatut[l[c.cle]] ?? 'gray'" />
                <template v-else>{{ valeur(c, l[c.cle]) }}</template>
              </td>
            </tr>
            <tr v-if="!lignes.data.length">
              <td :colspan="colonnes.length" class="px-4 py-10 text-center text-sm text-[#64748B]">
                Aucune donnée pour ces critères.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="border-t border-[#E2E8F0] px-4">
        <Pagination :page="lignes" />
      </div>
    </div>

    <!-- Totaux -->
    <div class="mt-5 grid gap-4 sm:grid-cols-3">
      <div v-for="t in totaux" :key="t.label" class="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm">
        <p class="text-xs font-medium uppercase tracking-wide text-[#64748B]">{{ t.label }}</p>
        <p class="mt-1 text-2xl font-bold text-[#102A4C]">{{ t.type === 'montant' ? fcfa(t.valeur) : nf.format(t.valeur) }}</p>
      </div>
    </div>
  </AppLayout>
</template>
