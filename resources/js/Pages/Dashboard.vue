<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import {
  Package, Boxes, ShoppingCart, FileText, Truck, TriangleAlert, HardHat, PackageCheck,
  ArrowDownToLine, ArrowUpFromLine, ArrowRight, Clock, TrendingUp, Layers, BellRing,
} from 'lucide-vue-next'
import AppLayout from '@/Layouts/AppLayout.vue'
import StatCard from '@/Components/StatCard.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import Panel from '@/Components/Panel.vue'
import LineChart from '@/Components/LineChart.vue'
import DonutChart from '@/Components/DonutChart.vue'

const props = defineProps({
  vue: String,
  donnees: Object,
  actions: Array,
  aTraiter: Array,
})

const iconesKpi = {
  package: Package, boxes: Boxes, cart: ShoppingCart, file: FileText,
  truck: Truck, alert: TriangleAlert, hardhat: HardHat, check: PackageCheck,
}
const iconesAction = { entree: ArrowDownToLine, sortie: ArrowUpFromLine, livraison: Truck, demande: FileText }
const couleursAction = {
  green: 'bg-emerald-50 text-emerald-600',
  red:   'bg-red-50 text-red-600',
  blue:  'bg-[#EAF3FF] text-[#1265D8]',
  purple:'bg-violet-50 text-violet-600',
}

const typesMouvement = {
  entree:         ['Entrée', 'success'],
  sortie:         ['Sortie', 'danger'],
  ajustement:     ['Ajustement', 'warning'],
  transfert_sortie:['Transfert −', 'purple'],
  transfert_entree:['Transfert +', 'purple'],
}
const statutsLivraison = { planifiee: ['Planifiée', 'purple'], en_cours: ['En cours', 'info'] }
const statutsAlerte    = { faible: ['Faible', 'warning'], rupture: ['Rupture', 'danger'] }
const badgesDemande    = {
  en_attente: 'warning', approuvee: 'success', refusee: 'danger',
  en_preparation: 'info', partiellement_satisfaite: 'purple', satisfaite: 'success',
}

const fmt = (n) => new Intl.NumberFormat('fr-FR').format(n)
const signe = (q) => (q > 0 ? `+${q}` : `${q}`)

const aujourdhui = computed(() => {
  const d = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
  return d.charAt(0).toUpperCase() + d.slice(1)
})

const gridKpi = computed(() =>
  props.vue === 'global'
    ? 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6'
    : 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-4'
)

const pointsEvolution = computed(() => (props.donnees.evolution ?? []).map((e) => ({ label: e.date, value: e.total })))
const totalCategories = computed(() => (props.donnees.categories ?? []).reduce((s, c) => s + c.value, 0))
</script>

<template>
  <Head title="Tableau de bord" />
  <AppLayout>

    <!-- Bandeau de bienvenue -->
    <div class="mb-6 overflow-hidden rounded-2xl"
         style="background: linear-gradient(135deg, #102A4C 0%, #1265D8 100%)">
      <div class="flex flex-wrap items-center justify-between gap-4 px-7 py-6">
        <div>
          <h1 class="text-2xl font-bold text-white">Tableau de bord</h1>
          <p class="mt-1 text-sm text-white/70">{{ aujourdhui }}</p>
        </div>
        <p class="rounded-xl bg-white/15 px-4 py-2 text-sm font-medium text-white/90">
          Bienvenue 👋
        </p>
      </div>
    </div>

    <!-- Bannières actions à traiter -->
    <div v-if="aTraiter?.length" class="mb-5 flex flex-wrap gap-3">
      <Link v-for="t in aTraiter" :key="t.label" :href="t.href"
        class="flex items-center gap-2.5 rounded-xl border px-4 py-2.5 text-sm font-medium shadow-sm transition hover:shadow-md"
        :class="t.couleur === 'orange'
          ? 'border-orange-200 bg-orange-50 text-orange-800 hover:bg-orange-100'
          : 'border-blue-200 bg-[#EAF3FF] text-[#1265D8] hover:bg-blue-100'">
        <BellRing :size="16" />
        {{ t.label }}
        <ArrowRight :size="13" />
      </Link>
    </div>

    <!-- KPI -->
    <div class="grid gap-4" :class="gridKpi">
      <StatCard v-for="k in donnees.kpis" :key="k.titre"
        :title="k.titre" :value="fmt(k.valeur)" :subtitle="k.sous_titre"
        :icon="iconesKpi[k.icone]" :color="k.couleur" :href="k.href" />
    </div>

    <!-- Vue complète -->
    <template v-if="vue === 'global'">
      <div class="mt-5 grid gap-4 xl:grid-cols-3">
        <Panel title="Évolution du stock (7 jours)" :icon="TrendingUp" :href="route('stocks.index')">
          <LineChart :points="pointsEvolution" />
        </Panel>

        <Panel title="Derniers mouvements" :icon="Clock" :href="route('mouvements.index')">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="text-[#64748B]">
                  <th class="py-2 font-medium">Type</th>
                  <th class="py-2 font-medium">Article</th>
                  <th class="py-2 font-medium">Quantité</th>
                  <th class="py-2 font-medium">Date</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(m, i) in donnees.mouvements" :key="i" class="border-t border-[#E2E8F0]">
                  <td class="py-2.5"><StatusBadge :label="typesMouvement[m.type][0]" :type="typesMouvement[m.type][1]" /></td>
                  <td class="py-2.5">
                    <p class="font-medium text-[#172B4D]">{{ m.article }}</p>
                    <p class="text-[#64748B]">{{ m.utilisateur }}</p>
                  </td>
                  <td class="whitespace-nowrap py-2.5 font-semibold" :class="m.quantite > 0 ? 'text-emerald-600' : 'text-red-600'">
                    {{ signe(m.quantite) }} {{ m.unite }}
                  </td>
                  <td class="whitespace-nowrap py-2.5 text-[#64748B]">{{ m.date }}</td>
                </tr>
                <tr v-if="!donnees.mouvements.length">
                  <td colspan="4" class="py-8 text-center text-sm text-[#64748B]">Aucun mouvement récent.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </Panel>

        <Panel title="Répartition par catégorie" :icon="Layers" :href="route('stocks.index')">
          <div v-if="donnees.categories.length" class="flex flex-wrap items-center gap-4">
            <DonutChart :segments="donnees.categories" :total="totalCategories" />
            <ul class="min-w-0 flex-1 space-y-1.5 text-sm">
              <li v-for="c in donnees.categories" :key="c.label" class="flex items-center justify-between gap-2">
                <span class="flex min-w-0 items-center gap-2">
                  <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ background: c.color }"></span>
                  <span class="truncate text-xs text-[#172B4D]">{{ c.label }}</span>
                </span>
                <span class="text-xs text-[#64748B]">{{ c.pct }} %</span>
              </li>
            </ul>
          </div>
          <p v-else class="py-6 text-center text-sm text-[#64748B]">Aucun stock enregistré.</p>
        </Panel>
      </div>

      <div class="mt-4 grid gap-4 xl:grid-cols-5">
        <div class="xl:col-span-3">
          <Panel title="Alertes de stock faible" tone="red" :icon="TriangleAlert"
            :href="route('articles.index', { statut: 'faible' })">
            <div v-if="donnees.alertes.length" class="overflow-x-auto">
              <table class="w-full text-left text-sm">
                <thead>
                  <tr class="text-[#64748B]">
                    <th class="py-2 font-medium">Article</th>
                    <th class="py-2 font-medium">Catégorie</th>
                    <th class="py-2 font-medium">Stock</th>
                    <th class="py-2 font-medium">Seuil</th>
                    <th class="py-2 font-medium">Statut</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="a in donnees.alertes" :key="a.reference" class="border-t border-[#E2E8F0]">
                    <td class="py-2.5">
                      <p class="font-medium text-[#172B4D]">{{ a.article }}</p>
                      <p class="font-mono text-xs text-[#64748B]">{{ a.reference }}</p>
                    </td>
                    <td class="py-2.5 text-sm text-[#172B4D]">{{ a.categorie }}</td>
                    <td class="py-2.5 font-semibold text-red-600">{{ fmt(a.stock) }} {{ a.unite }}</td>
                    <td class="py-2.5 text-sm text-[#64748B]">{{ fmt(a.seuil) }} {{ a.unite }}</td>
                    <td class="py-2.5"><StatusBadge :label="statutsAlerte[a.statut][0]" :type="statutsAlerte[a.statut][1]" /></td>
                  </tr>
                </tbody>
              </table>
            </div>
            <p v-else class="py-6 text-center text-sm text-emerald-600">
              ✓ Tous les stocks sont au-dessus du seuil.
            </p>
          </Panel>
        </div>

        <div class="xl:col-span-2">
          <Panel title="Prochaines livraisons" :icon="Truck" :href="route('livraisons.index')">
            <div class="overflow-x-auto">
              <table class="w-full text-left text-sm">
                <thead>
                  <tr class="text-[#64748B]">
                    <th class="py-2 font-medium">N°</th>
                    <th class="py-2 font-medium">Destinataire</th>
                    <th class="py-2 font-medium">Date</th>
                    <th class="py-2 font-medium">Statut</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="l in donnees.livraisons" :key="l.numero" class="border-t border-[#E2E8F0]">
                    <td class="py-2.5 font-mono text-xs text-[#64748B]">{{ l.numero }}</td>
                    <td class="py-2.5 text-[#172B4D]">{{ l.destinataire ?? '-' }}</td>
                    <td class="py-2.5 text-[#64748B]">{{ l.date }}</td>
                    <td class="py-2.5">
                      <StatusBadge v-if="l.en_retard" label="En retard" type="danger" />
                      <StatusBadge v-else :label="statutsLivraison[l.statut][0]" :type="statutsLivraison[l.statut][1]" />
                    </td>
                  </tr>
                  <tr v-if="!donnees.livraisons.length">
                    <td colspan="4" class="py-8 text-center text-sm text-[#64748B]">Aucune livraison à venir.</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </Panel>
        </div>
      </div>
    </template>

    <!-- Vue chantier -->
    <template v-else>
      <div class="mt-5">
        <Panel title="Mes dernières demandes" :icon="FileText" :href="route('demandes.index')">
          <table class="w-full text-left text-sm">
            <thead>
              <tr class="text-[#64748B]">
                <th class="py-2 font-medium">N°</th>
                <th class="py-2 font-medium">Chantier</th>
                <th class="py-2 font-medium">Date</th>
                <th class="py-2 font-medium">Statut</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="d in donnees.demandes" :key="d.numero" class="border-t border-[#E2E8F0]">
                <td class="py-2.5 font-mono text-xs text-[#64748B]">{{ d.numero }}</td>
                <td class="py-2.5 font-medium text-[#172B4D]">{{ d.chantier }}</td>
                <td class="py-2.5 text-[#64748B]">{{ d.date }}</td>
                <td class="py-2.5"><StatusBadge :label="d.statut_label" :type="badgesDemande[d.statut]" /></td>
              </tr>
              <tr v-if="!donnees.demandes.length">
                <td colspan="4" class="py-8 text-center text-sm text-[#64748B]">Aucune demande.</td>
              </tr>
            </tbody>
          </table>
        </Panel>
      </div>
    </template>

    <!-- Actions rapides -->
    <div v-if="actions.length" class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <Link v-for="a in actions" :key="a.label" :href="a.href"
        class="flex items-center gap-4 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm transition hover:shadow-md hover:-translate-y-0.5">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl" :class="couleursAction[a.couleur]">
          <component :is="iconesAction[a.icone]" :size="20" />
        </div>
        <div class="min-w-0 flex-1">
          <p class="font-semibold text-[#102A4C]">{{ a.label }}</p>
          <p class="truncate text-xs text-[#64748B]">{{ a.description }}</p>
        </div>
        <ArrowRight :size="15" class="shrink-0 text-[#64748B]" />
      </Link>
    </div>

  </AppLayout>
</template>
