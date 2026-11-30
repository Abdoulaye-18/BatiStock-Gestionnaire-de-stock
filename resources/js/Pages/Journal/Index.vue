<script setup>
import { reactive, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { Search, ScrollText, ShieldAlert, LogIn } from 'lucide-vue-next'
import AppLayout from '@/Layouts/AppLayout.vue'
import StatCard from '@/Components/StatCard.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import Pagination from '@/Components/Pagination.vue'
import { reactive, watch, computed } from 'vue'
import { Search, ScrollText, ShieldAlert, LogIn, Download } from 'lucide-vue-next'

const props = defineProps({
  journal: Object,
  filtres: Object,
  utilisateurs: Array,
  actions: Array,
  entites: Array,
  resume: Object,
})

const f = reactive({
  q: props.filtres?.q ?? '',
  user_id: props.filtres?.user_id ?? '',
  entite: props.filtres?.entite ?? '',
  action: props.filtres?.action ?? '',
  date_debut: props.filtres?.date_debut ?? '',
  date_fin: props.filtres?.date_fin ?? '',
})

let timer
watch(f, () => {
  clearTimeout(timer)
  timer = setTimeout(() => {
    router.get(route('journal.index'), { ...f }, { preserveState: true, replace: true })
  }, 300)
})

function reinitialiser() {
  Object.keys(f).forEach((k) => (f[k] = ''))
}

const lienExport = computed(() => route('journal.export', Object.fromEntries(Object.entries(f).filter(([, v]) => v !== ''))))
</script>

<template>
  <Head title="Journal d'activité" />
  <AppLayout>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
  <div>
    <h1 class="text-3xl font-bold text-blue-950">Journal d'activité</h1>
    <p class="text-slate-500">Qui a fait quoi, quand et d'où. Ce journal est en lecture seule.</p>
  </div>
  <a :href="lienExport"
    class="flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-emerald-700">
    <Download :size="16" /> Exporter en CSV
  </a>
</div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
      <StatCard title="Événements aujourd'hui" :value="resume.aujourdhui" subtitle="toutes actions" :icon="ScrollText" color="blue" />
      <StatCard title="Connexions aujourd'hui" :value="resume.connexions" subtitle="réussies" :icon="LogIn" color="green" />
      <StatCard title="Échecs de connexion" :value="resume.echecs" subtitle="sur les dernières 24 h"
        :icon="ShieldAlert" :color="resume.echecs > 0 ? 'red' : 'green'" />
    </div>

    <!-- Filtres -->
    <div class="mb-4 flex flex-wrap items-center gap-3">
      <div class="relative">
        <Search :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="f.q" placeholder="Détail ou adresse IP..."
          class="rounded-xl border-0 bg-white py-2.5 pl-9 pr-4 text-sm shadow-sm focus:ring-2 focus:ring-blue-400" />
      </div>
      <select v-model="f.user_id" class="rounded-xl border-0 bg-white py-2.5 text-sm shadow-sm">
        <option value="">Tous les utilisateurs</option>
        <option v-for="u in utilisateurs" :key="u.id" :value="u.id">{{ u.name }}</option>
      </select>
      <select v-model="f.action" class="rounded-xl border-0 bg-white py-2.5 text-sm shadow-sm">
        <option value="">Toutes les actions</option>
        <option v-for="a in actions" :key="a.value" :value="a.value">{{ a.label }}</option>
      </select>
      <select v-model="f.entite" class="rounded-xl border-0 bg-white py-2.5 text-sm shadow-sm">
        <option value="">Tous les objets</option>
        <option v-for="e in entites" :key="e.value" :value="e.value">{{ e.label }}</option>
      </select>
      <input type="date" v-model="f.date_debut" class="rounded-xl border-0 bg-white py-2.5 text-sm shadow-sm" />
      <input type="date" v-model="f.date_fin" class="rounded-xl border-0 bg-white py-2.5 text-sm shadow-sm" />
      <button @click="reinitialiser" class="text-sm font-medium text-blue-600 hover:underline">Réinitialiser</button>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white p-4 shadow-sm">
      <table class="w-full text-left text-sm">
        <thead class="text-slate-500">
          <tr>
            <th class="px-3 py-2 font-medium">Date</th>
            <th class="px-3 py-2 font-medium">Utilisateur</th>
            <th class="px-3 py-2 font-medium">Action</th>
            <th class="px-3 py-2 font-medium">Objet</th>
            <th class="px-3 py-2 font-medium">Détail</th>
            <th class="px-3 py-2 font-medium">IP</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="j in journal.data" :key="j.id" class="border-t border-slate-100">
            <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-500">{{ j.date }}</td>
            <td class="px-3 py-3 font-medium">{{ j.utilisateur ?? 'Non identifié' }}</td>
            <td class="px-3 py-3"><StatusBadge :label="j.action_label" :type="j.badge" /></td>
            <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-500">
              <span v-if="j.entite_label">{{ j.entite_label }}<span v-if="j.entite_id"> #{{ j.entite_id }}</span></span>
              <span v-else>-</span>
            </td>
            <td class="px-3 py-3">{{ j.detail ?? '-' }}</td>
            <td class="whitespace-nowrap px-3 py-3 font-mono text-xs text-slate-400">{{ j.ip ?? '-' }}</td>
          </tr>
          <tr v-if="!journal.data.length">
            <td colspan="6" class="px-3 py-8 text-center text-slate-400">Aucun événement pour ces critères.</td>
          </tr>
        </tbody>
      </table>
      <Pagination :page="journal" />
    </div>
  </AppLayout>
</template>