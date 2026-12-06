<script setup>
import { ref, watch } from 'vue'
import { Head, useForm, router, usePage } from '@inertiajs/vue3'
import { Plus, Pencil, Power, KeyRound, Copy, Check } from 'lucide-vue-next'
import AppLayout from '@/Layouts/AppLayout.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import Modal from '@/Components/Modal.vue'
import TextInput from '@/Components/TextInput.vue'
import InputLabel from '@/Components/InputLabel.vue'
import InputError from '@/Components/InputError.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

const props = defineProps({
  utilisateurs: Array,
  roles: Array,
  moiId: Number,
})

const badgesRole = { admin: 'purple', gestionnaire: 'info', chantier: 'warning', controle: 'success' }

// ----- Mot de passe temporaire (affiché une seule fois) -----
const page = usePage()
const secret = ref(null)
const copie = ref(false)

watch(() => page.props.flash?.mot_de_passe, (v) => { if (v) secret.value = v }, { immediate: true })

async function copier() {
  try {
    await navigator.clipboard.writeText(secret.value.valeur)
    copie.value = true
    setTimeout(() => (copie.value = false), 2000)
  } catch {
    // copie impossible : l'admin peut sélectionner le texte à la main
  }
}

// ----- Création / modification -----
const show = ref(false)
const editing = ref(null)
const form = useForm({ name: '', email: '', role_id: '' })

function ouvrirCreation() {
  editing.value = null
  form.reset()
  form.clearErrors()
  show.value = true
}

function ouvrirEdition(u) {
  editing.value = u
  form.clearErrors()
  form.name = u.name
  form.email = u.email
  form.role_id = u.role_id
  show.value = true
}

function enregistrer() {
  const opts = { preserveScroll: true, onSuccess: () => { show.value = false; form.reset() } }
  editing.value
    ? form.put(route('users.update', editing.value.id), opts)
    : form.post(route('users.store'), opts)
}

// ----- Actions -----
function basculer(u) {
  const verbe = u.actif ? 'Désactiver' : 'Réactiver'
  if (confirm(`${verbe} le compte de ${u.name} ?`)) {
    router.patch(route('users.statut', u.id), {}, { preserveScroll: true })
  }
}

function reinitialiser(u) {
  if (confirm(`Générer un nouveau mot de passe temporaire pour ${u.name} ? L'ancien ne fonctionnera plus.`)) {
    router.patch(route('users.mot-de-passe', u.id), {}, { preserveScroll: true })
  }
}
</script>

<template>
  <Head title="Utilisateurs" />
  <AppLayout>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-[#102A4C]">Utilisateurs</h1>
        <p class="text-sm text-[#64748B]">Comptes, rôles et accès à l'application</p>
      </div>
      <button @click="ouvrirCreation"
        class="btn-gradient inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold">
        <Plus :size="15" /> Nouvel utilisateur
      </button>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="border-b border-[#E2E8F0] bg-[#F5F8FC]">
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Nom</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Email</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Rôle</th>
            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">Statut</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-[#64748B]">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E2E8F0]">
          <tr v-for="u in utilisateurs" :key="u.id" class="transition hover:bg-[#F5F8FC]" :class="{ 'opacity-60': !u.actif }">
            <td class="px-4 py-3 font-medium text-[#172B4D]">
              {{ u.name }}
              <span v-if="u.id === moiId" class="text-xs font-normal text-[#64748B]">(vous)</span>
            </td>
            <td class="px-4 py-3 text-[#64748B]">{{ u.email }}</td>
            <td class="px-4 py-3">
              <StatusBadge :label="u.role" :type="badgesRole[u.role_code] ?? 'gray'" />
              <span v-if="u.chantiers_actifs" class="ml-2 text-xs text-[#64748B]">{{ u.chantiers_actifs }} chantier(s)</span>
            </td>
            <td class="px-4 py-3">
              <div class="flex flex-wrap gap-1">
                <StatusBadge :label="u.actif ? 'Actif' : 'Désactivé'" :type="u.actif ? 'success' : 'danger'" />
                <StatusBadge v-if="u.doit_changer_mot_de_passe" label="Mot de passe temporaire" type="warning" />
              </div>
            </td>
            <td class="px-4 py-3">
              <div class="flex justify-end gap-1.5">
                <button @click="ouvrirEdition(u)" title="Modifier"
                  class="rounded-lg p-1.5 text-[#64748B] transition hover:bg-[#EAF3FF] hover:text-[#1265D8]">
                  <Pencil :size="15" />
                </button>
                <template v-if="u.id !== moiId">
                  <button @click="reinitialiser(u)" title="Réinitialiser le mot de passe"
                    class="rounded-lg p-1.5 text-[#64748B] transition hover:bg-orange-50 hover:text-orange-600">
                    <KeyRound :size="15" />
                  </button>
                  <button @click="basculer(u)" :title="u.actif ? 'Désactiver' : 'Réactiver'"
                    class="rounded-lg p-1.5 text-[#64748B] transition hover:bg-red-50 hover:text-red-600">
                    <Power :size="15" />
                  </button>
                </template>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Formulaire -->
    <Modal :show="show" max-width="md" @close="show = false">
      <form @submit.prevent="enregistrer" class="p-6">
        <h2 class="mb-5 text-base font-semibold text-[#102A4C]">{{ editing ? "Modifier l'utilisateur" : 'Nouvel utilisateur' }}</h2>

        <div class="space-y-4">
          <div>
            <InputLabel for="name" value="Nom complet" />
            <TextInput id="name" v-model="form.name" class="mt-1 block w-full" />
            <InputError class="mt-1" :message="form.errors.name" />
          </div>
          <div>
            <InputLabel for="email" value="Email" />
            <TextInput id="email" type="email" v-model="form.email" class="mt-1 block w-full" />
            <InputError class="mt-1" :message="form.errors.email" />
          </div>
          <div>
            <InputLabel for="role" value="Rôle" />
            <select id="role" v-model="form.role_id"
              class="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:ring-2 focus:ring-blue-100">
              <option value="">Choisir...</option>
              <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.nom }}</option>
            </select>
            <InputError class="mt-1" :message="form.errors.role_id" />
          </div>

          <p v-if="!editing" class="rounded-xl border border-blue-200 bg-[#EAF3FF] p-3 text-xs text-[#1265D8]">
            Un mot de passe temporaire sera généré et affiché une seule fois. L'utilisateur devra le changer à sa première connexion.
          </p>
        </div>

        <div class="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" @click="show = false">Annuler</SecondaryButton>
          <PrimaryButton :disabled="form.processing">{{ editing ? 'Enregistrer' : 'Créer le compte' }}</PrimaryButton>
        </div>
      </form>
    </Modal>

    <!-- Mot de passe temporaire -->
    <Modal :show="!!secret" max-width="md" @close="secret = null">
      <div v-if="secret" class="p-6">
        <h2 class="mb-4 text-base font-semibold text-[#102A4C]">Mot de passe temporaire</h2>
        <p class="text-sm text-[#64748B]">
          Communiquez ces identifiants à l'utilisateur. Ce mot de passe <strong class="text-[#172B4D]">ne sera plus affiché</strong> :
          il devra le remplacer dès sa première connexion.
        </p>
        <div class="mt-4 space-y-2 rounded-xl border border-[#E2E8F0] bg-[#F5F8FC] p-4 text-sm">
          <p><span class="text-[#64748B]">Email :</span> <span class="font-medium text-[#172B4D]">{{ secret.email }}</span></p>
          <p>
            <span class="text-[#64748B]">Mot de passe :</span>
            <span class="select-all font-mono text-base font-semibold text-[#102A4C]">{{ secret.valeur }}</span>
          </p>
        </div>
        <div class="mt-5 flex justify-end gap-3">
          <button type="button" @click="copier"
            class="inline-flex items-center gap-2 rounded-xl border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-medium text-[#172B4D] shadow-sm transition hover:bg-[#F5F8FC]">
            <component :is="copie ? Check : Copy" :size="15" /> {{ copie ? 'Copié ✓' : 'Copier' }}
          </button>
          <PrimaryButton @click="secret = null">J'ai noté le mot de passe</PrimaryButton>
        </div>
      </div>
    </Modal>
  </AppLayout>
</template>
