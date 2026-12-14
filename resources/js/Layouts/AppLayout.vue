<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import {
  LayoutDashboard, Package, Boxes, ArrowLeftRight, Factory, Users,
  HardHat, ClipboardList, Truck, UserCog, LogOut, Search, Bell,
  Tags, Warehouse, FileText, Contact, ScrollText, Car, FileSpreadsheet, Menu, X, Sparkles,
} from 'lucide-vue-next'

const user = computed(() => usePage().props.auth.user)

const all = ['admin', 'gestionnaire', 'chantier', 'controle']
const lecture = ['admin', 'gestionnaire', 'controle']
const flash = computed(() => usePage().props.flash ?? {})
const errors = computed(() => usePage().props.errors ?? {})
const alertes = computed(() => usePage().props.alertes ?? 0)
const recherche = ref('')
const peutChercher = computed(() => user.value.role !== 'chantier')
const mobileOpen = ref(false)

function chercher() {
  if (recherche.value.trim()) {
    router.get(route('articles.index'), { q: recherche.value.trim() })
    mobileOpen.value = false
  }
}

const sections = [
  {
    label: 'PRINCIPAL',
    items: [
      { label: 'Tableau de bord', route: 'dashboard', icon: LayoutDashboard, roles: all },
    ],
  },
  {
    label: 'INVENTAIRE',
    items: [
      { label: 'Articles', route: 'articles.index', icon: Package, roles: lecture },
      { label: 'Catégories', route: 'categories.index', icon: Tags, roles: lecture },
      { label: 'Dépôts', route: 'entrepots.index', icon: Warehouse, roles: lecture },
      { label: 'Stocks', route: 'stocks.index', icon: Boxes, roles: lecture },
      { label: 'Mouvements', route: 'mouvements.index', icon: ArrowLeftRight, roles: lecture },
      { label: 'Recommandations', route: 'recommandations.index', icon: Sparkles, roles: lecture },
    ],
  },
  {
    label: 'PARTENAIRES',
    items: [
      { label: 'Fournisseurs', route: 'fournisseurs.index', icon: Factory, roles: ['admin', 'gestionnaire'] },
      { label: 'Clients', route: 'clients.index', icon: Users, roles: lecture },
      { label: 'Livreurs', route: 'livreurs.index', icon: Contact, roles: lecture },
      { label: 'Véhicules', route: 'vehicules.index', icon: Car, roles: lecture },
    ],
  },
  {
    label: 'OPÉRATIONS',
    items: [
      { label: 'Chantiers', route: 'chantiers.index', icon: HardHat, roles: all },
      { label: 'Demandes', route: 'demandes.index', icon: FileText, roles: all },
      { label: 'Commandes', route: 'commandes.index', icon: ClipboardList, roles: lecture },
      { label: 'Livraisons', route: 'livraisons.index', icon: Truck, roles: lecture },
    ],
  },
  {
    label: 'ADMINISTRATION',
    items: [
      { label: 'Rapports', route: 'rapports.index', icon: FileSpreadsheet, roles: lecture },
      { label: 'Utilisateurs', route: 'users.index', icon: UserCog, roles: ['admin'] },
      { label: 'Journal', route: 'journal.index', icon: ScrollText, roles: ['admin'] },
    ],
  },
]

const visibleSections = computed(() =>
  sections.map((s) => ({
    ...s,
    items: s.items.filter((m) => m.roles.includes(user.value.role)),
  })).filter((s) => s.items.length)
)

const href = (item) => (route().has(item.route) ? route(item.route) : '#')
const isActive = (item) => route().has(item.route) && route().current(item.route.replace('.index', '.*'))

const notifs = computed(() => usePage().props.notifications ?? { non_lues: 0, recentes: [] })
const ouvert = ref(false)

let minuteur
onMounted(() => {
  minuteur = setInterval(() => router.reload({ only: ['notifications', 'alertes'] }), 15000)
})
onUnmounted(() => clearInterval(minuteur))
</script>

<template>
  <div class="min-h-screen flex bg-[#F3F8FF] text-[#172B4D]">

    <!-- ======= SIDEBAR DESKTOP ======= -->
    <aside
      class="hidden md:flex w-64 shrink-0 flex-col sticky top-0 h-screen overflow-hidden"
      style="background: linear-gradient(135deg, #102A4C 0%, #1265D8 100%)"
    >
      <!-- Logo -->
      <div class="flex items-center gap-3 px-5 pt-5 pb-4">
        <img src="/images/logo.png" alt="BatiStock" class="h-10 w-auto object-contain brightness-0 invert" />
      </div>

      <!-- Navigation par sections -->
      <nav class="flex-1 overflow-y-auto px-3 pb-3 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
        <div v-for="section in visibleSections" :key="section.label" class="mb-4">
          <p class="mb-1 px-3 text-[10px] font-semibold tracking-widest text-white/50">{{ section.label }}</p>
          <Link
            v-for="item in section.items"
            :key="item.label"
            :href="href(item)"
            class="group relative mb-0.5 flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-all"
            :class="isActive(item)
              ? 'bg-white/18 text-white font-semibold shadow-sm before:absolute before:left-0 before:top-2 before:bottom-2 before:w-0.5 before:rounded-full before:bg-white/80'
              : 'text-white/80 hover:bg-white/10 hover:text-white'"
          >
            <component :is="item.icon" :size="17" class="shrink-0" />
            {{ item.label }}
          </Link>
        </div>
      </nav>

      <!-- Déconnexion -->
      <div class="border-t border-white/15 px-3 py-3">
        <Link
          :href="route('logout')"
          method="post"
          as="button"
          class="btn-gradient-dark flex w-full items-center gap-3 rounded-xl border border-white/15 px-3 py-2.5 text-sm font-semibold focus:outline-none focus-visible:ring-4 focus-visible:ring-white/25"
        >
          <LogOut :size="17" class="shrink-0" />
          Déconnexion
        </Link>
      </div>
    </aside>

    <!-- ======= SIDEBAR MOBILE (tiroir) ======= -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition-opacity duration-200"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div v-if="mobileOpen" class="fixed inset-0 z-40 bg-black/40 md:hidden" @click="mobileOpen = false"></div>
      </Transition>

      <Transition
        enter-active-class="transition-transform duration-250"
        enter-from-class="-translate-x-full"
        enter-to-class="translate-x-0"
        leave-active-class="transition-transform duration-200"
        leave-from-class="translate-x-0"
        leave-to-class="-translate-x-full"
      >
        <aside
          v-if="mobileOpen"
          class="fixed left-0 top-0 z-50 flex h-full w-72 flex-col md:hidden"
          style="background: linear-gradient(135deg, #102A4C 0%, #1265D8 100%)"
        >
          <div class="flex items-center justify-between px-5 pt-5 pb-4">
            <img src="/images/logo.png" alt="BatiStock" class="h-10 w-auto object-contain brightness-0 invert" />
            <button @click="mobileOpen = false" class="text-white/70 hover:text-white">
              <X :size="20" />
            </button>
          </div>

          <nav class="flex-1 overflow-y-auto px-3 pb-3">
            <div v-for="section in visibleSections" :key="section.label" class="mb-4">
              <p class="mb-1 px-3 text-[10px] font-semibold tracking-widest text-white/50">{{ section.label }}</p>
              <Link
                v-for="item in section.items"
                :key="item.label"
                :href="href(item)"
                @click="mobileOpen = false"
                class="group relative mb-0.5 flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-all"
                :class="isActive(item)
                  ? 'bg-white/18 text-white font-semibold shadow-sm before:absolute before:left-0 before:top-2 before:bottom-2 before:w-0.5 before:rounded-full before:bg-white/80'
                  : 'text-white/80 hover:bg-white/10 hover:text-white'"
              >
                <component :is="item.icon" :size="17" class="shrink-0" />
                {{ item.label }}
              </Link>
            </div>
          </nav>

          <div class="border-t border-white/15 px-3 py-3">
            <Link :href="route('logout')" method="post" as="button"
              class="btn-gradient-dark flex w-full items-center gap-3 rounded-xl border border-white/15 px-3 py-2.5 text-sm font-semibold focus:outline-none focus-visible:ring-4 focus-visible:ring-white/25">
              <LogOut :size="17" /> Déconnexion
            </Link>
          </div>
        </aside>
      </Transition>
    </Teleport>

    <!-- ======= CONTENU PRINCIPAL ======= -->
    <div class="flex-1 min-w-0 flex flex-col">

      <!-- En-tête -->
      <header class="sticky top-0 z-30 flex items-center justify-between gap-4 border-b border-[#E2E8F0] bg-white px-6 py-3 shadow-sm">

        <!-- Burger mobile -->
        <button @click="mobileOpen = true" class="shrink-0 text-slate-500 hover:text-slate-700 md:hidden">
          <Menu :size="22" />
        </button>

        <!-- Barre de recherche -->
        <div class="relative w-full max-w-sm" :class="{ invisible: !peutChercher }">
          <Search :size="15" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            v-model="recherche"
            @keyup.enter="chercher"
            type="text"
            placeholder="Rechercher un article…"
            class="w-full rounded-xl border border-[#E2E8F0] bg-[#F5F8FC] py-2 pl-9 pr-4 text-sm text-[#172B4D] placeholder-slate-400 focus:border-[#1265D8] focus:outline-none focus:ring-2 focus:ring-blue-100"
          />
        </div>

        <!-- Actions de droite -->
        <div class="flex items-center gap-3">

          <!-- Cloche de notifications -->
          <div class="relative">
            <button type="button" @click="ouvert = !ouvert"
              class="relative flex h-9 w-9 items-center justify-center rounded-xl border border-[#E2E8F0] bg-white text-slate-500 transition hover:bg-slate-50 hover:text-slate-700"
              title="Notifications">
              <Bell :size="18" />
              <span v-if="notifs.non_lues > 0"
                class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white">
                {{ notifs.non_lues }}
              </span>
            </button>

            <div v-if="ouvert" class="fixed inset-0 z-40" @click="ouvert = false"></div>
            <div v-if="ouvert" class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-[#E2E8F0]">
              <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <p class="text-sm font-semibold text-[#102A4C]">Notifications</p>
                <Link v-if="notifs.non_lues > 0" :href="route('notifications.lues')" method="patch" as="button" preserve-scroll
                  class="text-xs font-medium text-[#1265D8] hover:underline">
                  Tout marquer comme lu
                </Link>
              </div>
              <ul class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                <li v-for="n in notifs.recentes" :key="n.id">
                  <Link :href="route('notifications.lire', n.id)" method="patch" as="button" @click="ouvert = false"
                    class="block w-full px-4 py-3 text-left transition hover:bg-slate-50"
                    :class="n.lu ? '' : 'bg-blue-50/50'">
                    <p class="text-sm" :class="n.lu ? 'text-slate-600' : 'font-semibold text-[#102A4C]'">{{ n.titre }}</p>
                    <p class="text-xs text-slate-500">{{ n.message }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">{{ n.date }}</p>
                  </Link>
                </li>
                <li v-if="!notifs.recentes.length" class="px-4 py-6 text-center text-sm text-slate-400">Aucune notification.</li>
              </ul>
              <Link v-if="alertes > 0" :href="route('articles.index', { statut: 'faible' })" @click="ouvert = false"
                class="block border-t border-slate-100 bg-red-50 px-4 py-3 text-sm text-red-700 hover:bg-red-100">
                {{ alertes }} article(s) en stock faible
              </Link>
            </div>
          </div>

          <!-- Avatar / profil -->
          <Link :href="route('profile.edit')" title="Mon profil"
            class="flex items-center gap-2.5 rounded-xl border border-[#E2E8F0] bg-white px-3 py-1.5 transition hover:bg-slate-50">
            <div class="flex h-7 w-7 items-center justify-center rounded-full bg-[#1265D8] text-xs font-bold text-white">
              {{ user.name.charAt(0).toUpperCase() }}
            </div>
            <div class="hidden sm:block">
              <p class="text-xs font-semibold text-[#172B4D] leading-tight">{{ user.name }}</p>
              <p class="text-[10px] text-slate-400 capitalize leading-tight">{{ user.role?.code ?? '' }}</p>
            </div>
          </Link>
        </div>
      </header>

      <!-- Contenu de page -->
      <main class="app-main flex-1 px-6 py-6 lg:px-8">
        <!-- Flash succès -->
        <Transition
          enter-active-class="transition-all duration-300"
          enter-from-class="opacity-0 -translate-y-2"
          enter-to-class="opacity-100 translate-y-0"
        >
          <div v-if="flash.success"
            class="mb-5 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm">
            <svg class="h-4 w-4 shrink-0 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            {{ flash.success }}
          </div>
        </Transition>

        <!-- Flash erreur -->
        <div v-if="errors.suppression || errors.statut"
          class="mb-5 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 shadow-sm">
          <svg class="h-4 w-4 shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
          </svg>
          {{ errors.suppression ?? errors.statut }}
        </div>

        <slot />
      </main>
    </div>
  </div>
</template>
