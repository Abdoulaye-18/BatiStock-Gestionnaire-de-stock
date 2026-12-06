<script setup>
import { ref, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { Search } from 'lucide-vue-next'
import AppLayout from '@/Layouts/AppLayout.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import Pagination from '@/Components/Pagination.vue'

const props = defineProps({ articles: Object, entrepots: Array, q: String })

const search = ref(props.q ?? '')
let timer
watch(search, (v) => {
  clearTimeout(timer)
  timer = setTimeout(() => router.get(route('stocks.index'), { q: v }, { preserveState: true, replace: true }), 300)
})

const statuts = {
  ok:      ['Normal', 'success'],
  faible:  ['Faible', 'warning'],
  rupture: ['Rupture', 'danger'],
}
</script>

<template>
  <Head title="Stocks" />
  <AppLayout>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-[#102A4C]">Stocks</h1>
        <p class="text-sm text-[#64748B]">Quantités disponibles par dépôt</p>
      </div>
    </div>

    <!-- Recherche -->
    <div class="relative mb-4 w-full max-w-sm">
      <Search :size="15" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
      <input v-model="search" placeholder="Nom ou référence…"
        class="w-full rounded-xl border border-[#E2E8F0] bg-white py-2.5 pl-9 pr-4 text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:outline-none focus:ring-2 focus:ring-blue-100" />
    </div>

    <!-- Tableau -->
    <div class="overflow-x-auto rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-[#E2E8F0] bg-[#F5F8FC]">
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Article</th>
            <th v-for="e in entrepots" :key="e.id" class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">{{ e.nom }}</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Total</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Seuil</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Statut</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E2E8F0]">
          <tr v-for="a in articles.data" :key="a.id" class="transition hover:bg-[#F5F8FC]">
            <td class="px-4 py-3">
              <p class="font-medium text-[#172B4D]">{{ a.nom }}</p>
              <p class="font-mono text-xs text-[#64748B]">{{ a.reference }}</p>
            </td>
            <td v-for="e in entrepots" :key="e.id" class="px-4 py-3 text-[#172B4D]">
              {{ a.par_depot[e.id] ?? 0 }} {{ a.unite }}
            </td>
            <td class="px-4 py-3 font-semibold text-[#102A4C]">{{ a.total }} {{ a.unite }}</td>
            <td class="px-4 py-3 text-[#64748B]">{{ a.seuil }}</td>
            <td class="px-4 py-3">
              <StatusBadge :label="statuts[a.statut][0]" :type="statuts[a.statut][1]" />
            </td>
          </tr>
          <tr v-if="!articles.data.length">
            <td :colspan="entrepots.length + 4" class="px-4 py-10 text-center text-sm text-[#64748B]">
              Aucun article en stock.
            </td>
          </tr>
        </tbody>
      </table>
      <div class="border-t border-[#E2E8F0] px-4">
        <Pagination :page="articles" />
      </div>
    </div>
  </AppLayout>
</template>
