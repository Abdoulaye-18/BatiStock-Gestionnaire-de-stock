<script setup>
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import {
  Sparkles, Download, TriangleAlert, ShoppingCart, Eye, Boxes, TrendingUp, TrendingDown, Search,
  LoaderCircle, ChevronDown, Info, Bot, Cpu,
} from 'lucide-vue-next'
import AppLayout from '@/Layouts/AppLayout.vue'
import StatCard from '@/Components/StatCard.vue'

const props = defineProps({
  analyse: Object,
  ia_configuree: Boolean,
  analyse_ia: Object,
})

const nombre = (n) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(n)

const filtre = ref('tous')
const recherche = ref('')
const ouvert = ref(null)
const aide = ref(false)
const chargementIA = ref(false)

const r = computed(() => props.analyse.resume)
const p = computed(() => props.analyse.parametres)

const filtres = computed(() => [
  { id: 'tous', libelle: 'Tous', n: r.value.articles_analyses },
  { id: 'critique', libelle: 'Critiques', n: r.value.critiques },
  { id: 'haute', libelle: 'À commander', n: r.value.a_commander },
  { id: 'moyenne', libelle: 'À surveiller', n: r.value.a_surveiller },
  { id: 'ok', libelle: 'Suffisants', n: r.value.suffisants },
])

const lignes = computed(() => {
  const q = recherche.value.trim().toLowerCase()

  return props.analyse.lignes.filter((l) =>
    (filtre.value === 'tous' || l.urgence === filtre.value)
    && (!q || l.nom.toLowerCase().includes(q) || l.reference.toLowerCase().includes(q)),
  )
})

const styles = {
  critique: { badge: 'bg-red-50 text-red-700 ring-red-200', barre: 'bg-red-500' },
  haute: { badge: 'bg-orange-50 text-orange-700 ring-orange-200', barre: 'bg-orange-400' },
  moyenne: { badge: 'bg-blue-50 text-[#1265D8] ring-blue-200', barre: 'bg-[#1265D8]' },
  ok: { badge: 'bg-emerald-50 text-emerald-700 ring-emerald-200', barre: 'bg-emerald-500' },
}

const confiances = { elevee: 'Élevée', moyenne: 'Moyenne', faible: 'Faible (peu d\'historique)' }

function largeur(l) {
  if (l.couverture_jours === null) return 0

  return Math.max(3, Math.min(100, (l.couverture_jours / (p.value.delai_appro_jours + p.value.horizon_jours)) * 100))
}

const reperePct = computed(() => (p.value.delai_appro_jours / (p.value.delai_appro_jours + p.value.horizon_jours)) * 100)

function genererIA() {
  chargementIA.value = true
  router.reload({ only: ['analyse_ia'], preserveScroll: true, onFinish: () => (chargementIA.value = false) })
}
</script>

<template>
  <Head title="Recommandations" />
  <AppLayout>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="flex items-center gap-2 text-2xl font-bold text-[#102A4C]">
          <Sparkles :size="24" class="text-[#1265D8]" /> Recommandations d'approvisionnement
        </h1>
        <p class="text-sm text-[#64748B]">Prévision des ruptures à partir de la consommation réelle, pour commander avant qu'il soit trop tard.</p>
      </div>
      <a :href="route('recommandations.export')"
        class="flex items-center gap-2 rounded-xl border border-[#D7E3F3] bg-white px-4 py-2.5 text-sm font-medium text-[#1265D8] shadow-sm transition hover:bg-[#EAF3FF]">
        <Download :size="16" /> Exporter la commande (CSV)
      </a>
    </div>

    <!-- Indicateurs -->
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <StatCard title="Critiques" :value="r.critiques" subtitle="Rupture avant livraison fournisseur" :icon="TriangleAlert" color="red" />
      <StatCard title="À commander" :value="r.a_commander" subtitle="Point de commande atteint" :icon="ShoppingCart" color="orange" />
      <StatCard title="À surveiller" :value="r.a_surveiller" subtitle="Rupture estimée à moyen terme" :icon="Eye" color="blue" />
      <StatCard title="Quantité à commander" :value="nombre(r.quantite_totale)" :subtitle="`${r.articles_analyses} articles analysés`" :icon="Boxes" color="purple" />
    </div>

    <!-- Analyse IA -->
    <section class="mb-6 overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 bg-gradient-to-r from-[#102A4C] to-[#1265D8] px-5 py-4 text-white">
        <div class="flex items-center gap-3">
          <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15"><Sparkles :size="20" /></div>
          <div>
            <h2 class="font-semibold">Analyse de l'assistant IA</h2>
            <p class="text-xs text-blue-100">Un avis rédigé à partir des chiffres ci-dessous</p>
          </div>
        </div>
        <button @click="genererIA" :disabled="chargementIA"
          class="flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-[#102A4C] shadow transition hover:bg-blue-50 disabled:opacity-60">
          <LoaderCircle v-if="chargementIA" :size="16" class="animate-spin" />
          <Sparkles v-else :size="16" />
          {{ analyse_ia ? "Régénérer l'analyse" : "Générer l'analyse" }}
        </button>
      </div>

      <div class="px-5 py-4">
        <p v-if="chargementIA" class="text-sm text-[#64748B]">L'assistant analyse vos stocks…</p>

        <template v-else-if="analyse_ia">
          <p class="whitespace-pre-line text-sm leading-relaxed text-[#172B4D]">{{ analyse_ia.texte }}</p>
          <p class="mt-3 flex items-center gap-1.5 text-xs text-[#94a3b8]">
            <component :is="analyse_ia.source === 'ia' ? Bot : Cpu" :size="13" />
            <template v-if="analyse_ia.source === 'ia'">Rédigé par l'IA Claude ({{ analyse_ia.modele }}) à partir des chiffres calculés. Les quantités viennent du moteur de calcul, pas de l'IA.</template>
            <template v-else>Texte automatique : {{ ia_configuree ? "l'IA est momentanément indisponible." : "aucune clé IA n'est configurée." }}</template>
          </p>
        </template>

        <p v-else class="text-sm text-[#64748B]">Cliquez sur « Générer l'analyse » pour obtenir un résumé des priorités d'achat et un conseil d'action.</p>
      </div>
    </section>

    <!-- Méthode -->
    <button @click="aide = !aide" class="mb-3 flex items-center gap-2 text-sm font-medium text-[#1265D8]">
      <Info :size="15" /> Comment sont calculées ces recommandations ?
      <ChevronDown :size="15" class="transition" :class="aide ? 'rotate-180' : ''" />
    </button>
    <div v-if="aide" class="mb-6 rounded-2xl border border-[#E2E8F0] bg-white p-5 text-sm leading-relaxed text-[#172B4D] shadow-sm">
      <ol class="list-decimal space-y-1.5 pl-5">
        <li><b>Consommation par jour</b> : moyenne pondérée des sorties des 14 derniers jours (50 %), 30 jours (30 %) et 90 jours (20 %). Les matériaux rapportés au dépôt après une livraison partielle sont retirés.</li>
        <li><b>Stock disponible</b> = stock réel moins les quantités déjà promises à des clients et chantiers (commandes et demandes en cours).</li>
        <li><b>Couverture</b> = stock disponible ÷ consommation par jour : le nombre de jours avant la rupture.</li>
        <li><b>Point de commande</b> = consommation × {{ p.delai_appro_jours }} jours (délai fournisseur estimé) + stock de sécurité ({{ p.securite_jours }} jours de consommation, ou le seuil d'alerte s'il est plus grand).</li>
        <li><b>Quantité recommandée</b> = de quoi couvrir {{ p.horizon_jours }} jours après la réception, moins le stock disponible. Elle n'apparaît que si le point de commande est atteint.</li>
      </ol>
      <p class="mt-3 text-xs text-[#64748B]">Un article sans aucune sortie sur 90 jours n'est pas prévisible : la recommandation se base alors uniquement sur son seuil d'alerte, avec une confiance « faible ». Les paramètres (délai, horizon, sécurité) se règlent dans le fichier de configuration.</p>
    </div>

    <!-- Filtres -->
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap gap-2">
        <button v-for="f in filtres" :key="f.id" @click="filtre = f.id"
          class="rounded-xl px-3.5 py-2 text-sm font-medium transition"
          :class="filtre === f.id ? 'bg-[#102A4C] text-white shadow' : 'border border-[#E2E8F0] bg-white text-[#64748B] hover:bg-[#F5F8FC]'">
          {{ f.libelle }} <span class="ml-1 text-xs opacity-70">{{ f.n }}</span>
        </button>
      </div>
      <div class="relative w-full max-w-xs">
        <Search :size="15" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="recherche" placeholder="Nom ou référence…"
          class="w-full rounded-xl border border-[#E2E8F0] bg-white py-2.5 pl-9 pr-4 text-sm shadow-sm focus:border-[#1265D8] focus:outline-none focus:ring-2 focus:ring-blue-100" />
      </div>
    </div>

    <!-- Tableau -->
    <div class="overflow-x-auto rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-[#E2E8F0] bg-[#F5F8FC] text-xs font-semibold uppercase tracking-wide text-[#64748B]">
            <th class="px-4 py-3">Article</th>
            <th class="px-4 py-3">Stock disponible</th>
            <th class="px-4 py-3">Consommation</th>
            <th class="min-w-[170px] px-4 py-3">Couverture</th>
            <th class="px-4 py-3">Urgence</th>
            <th class="px-4 py-3 text-right">À commander</th>
            <th class="px-4 py-3">Fournisseur</th>
          </tr>
        </thead>
        <tbody>
          <template v-for="l in lignes" :key="l.article_id">
            <tr class="cursor-pointer border-b border-[#EEF2F7] transition hover:bg-[#F8FBFF]" @click="ouvert = ouvert === l.article_id ? null : l.article_id">
              <td class="px-4 py-3">
                <p class="font-medium text-[#102A4C]">{{ l.nom }}</p>
                <p class="text-xs text-[#64748B]">{{ l.reference }}<template v-if="l.categorie"> · {{ l.categorie }}</template></p>
              </td>
              <td class="px-4 py-3">
                <p class="font-semibold text-[#172B4D]">{{ nombre(l.disponible) }} <span class="text-xs font-normal text-[#64748B]">{{ l.unite }}</span></p>
                <p v-if="l.engage > 0" class="text-xs text-orange-600">{{ nombre(l.engage) }} déjà réservé(s)</p>
                <p v-else class="text-xs text-[#94a3b8]">stock réel {{ nombre(l.stock) }}</p>
              </td>
              <td class="px-4 py-3">
                <template v-if="l.conso_jour > 0">
                  <p class="font-medium text-[#172B4D]">{{ nombre(l.conso_jour) }} <span class="text-xs font-normal text-[#64748B]">/jour</span></p>
                  <p v-if="l.tendance_pct !== null" class="flex items-center gap-1 text-xs"
                    :class="l.tendance_pct >= 10 ? 'text-red-600' : l.tendance_pct <= -10 ? 'text-emerald-600' : 'text-[#94a3b8]'">
                    <TrendingUp v-if="l.tendance_pct >= 10" :size="12" />
                    <TrendingDown v-else-if="l.tendance_pct <= -10" :size="12" />
                    {{ l.tendance_pct > 0 ? '+' : '' }}{{ l.tendance_pct }} % sur 14 j
                  </p>
                </template>
                <span v-else class="text-xs text-[#94a3b8]">Aucune sortie</span>
              </td>
              <td class="px-4 py-3">
                <template v-if="l.couverture_jours !== null">
                  <p class="text-xs font-semibold text-[#172B4D]">{{ nombre(l.couverture_jours) }} jours <span class="font-normal text-[#64748B]">· rupture le {{ l.rupture_estimee_label }}</span></p>
                  <div class="relative mt-1.5 h-2 rounded-full bg-[#EEF2F7]">
                    <div class="h-2 rounded-full" :class="styles[l.urgence].barre" :style="{ width: largeur(l) + '%' }"></div>
                    <div class="absolute -top-0.5 h-3 w-px bg-[#102A4C]/40" :style="{ left: reperePct + '%' }" title="Délai fournisseur estimé"></div>
                  </div>
                </template>
                <span v-else class="text-xs text-[#94a3b8]">Non prévisible</span>
              </td>
              <td class="px-4 py-3">
                <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1" :class="styles[l.urgence].badge">{{ l.urgence_label }}</span>
              </td>
              <td class="px-4 py-3 text-right">
                <p v-if="l.quantite_recommandee > 0" class="text-base font-bold text-[#102A4C]">{{ nombre(l.quantite_recommandee) }} <span class="text-xs font-normal text-[#64748B]">{{ l.unite }}</span></p>
                <span v-else class="text-[#cbd5e1]">—</span>
              </td>
              <td class="px-4 py-3 text-[#64748B]">{{ l.fournisseur ?? '—' }}</td>
            </tr>

            <tr v-if="ouvert === l.article_id" class="border-b border-[#EEF2F7] bg-[#F8FBFF]">
              <td colspan="7" class="px-6 py-4">
                <p class="text-sm text-[#172B4D]">{{ l.raison }}</p>
                <dl class="mt-3 grid gap-x-8 gap-y-2 text-xs text-[#64748B] sm:grid-cols-3 lg:grid-cols-5">
                  <div><dt>Stock réel</dt><dd class="font-semibold text-[#172B4D]">{{ nombre(l.stock) }}</dd></div>
                  <div><dt>Point de commande</dt><dd class="font-semibold text-[#172B4D]">{{ nombre(l.point_commande) }}</dd></div>
                  <div><dt>Stock de sécurité</dt><dd class="font-semibold text-[#172B4D]">{{ nombre(l.securite) }}</dd></div>
                  <div><dt>Seuil d'alerte</dt><dd class="font-semibold text-[#172B4D]">{{ nombre(l.seuil_alerte) }}</dd></div>
                  <div><dt>Confiance de la prévision</dt><dd class="font-semibold text-[#172B4D]">{{ confiances[l.confiance] }}</dd></div>
                </dl>
                <p v-if="l.fournisseur_telephone" class="mt-2 text-xs text-[#64748B]">Dernier fournisseur : {{ l.fournisseur }} · {{ l.fournisseur_telephone }}</p>
              </td>
            </tr>
          </template>

          <tr v-if="!lignes.length">
            <td colspan="7" class="px-4 py-12 text-center text-sm text-[#64748B]">Aucun article dans cette catégorie.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <p class="mt-3 text-xs text-[#94a3b8]">Le trait vertical de la barre de couverture marque le délai fournisseur estimé ({{ p.delai_appro_jours }} jours) : en dessous, la rupture arrive avant la livraison.</p>
  </AppLayout>
</template>