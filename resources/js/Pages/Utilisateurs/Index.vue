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
        <h1 class="text-3xl font-bold text-blue-950">Utilisateurs</h1>
        <p class="text-slate-500">Comptes, rôles et accès à l'application</p>
      </div>
      <button @click="ouvrirCreation"
        class="flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-blue-700">
        <Plus :size="16" /> Nouvel utilisateur
      </button>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white p-4 shadow-sm">
      <table class="w-full text-left text-sm">
        <thead class="text-slate-500">
          <tr>
            <th class="px-3 py-2 font-medium">Nom</th>
            <th class="px-3 py-2 font-medium">Email</th>
            <th class="px-3 py-2 font-medium">Rôle</th>
            <th class="px-3 py-2 font-medium">Statut</th>
            <th class="px-3 py-2 text-right font-medium">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="u in utilisateurs" :key="u.id" class="border-t border-slate-100" :class="{ 'opacity-60': !u.actif }">
            <td class="px-3 py-3 font-medium">
              {{ u.name }}
              <span v-if="u.id === moiId" class="text-xs font-normal text-slate-400">(vous)</span>
            </td>
            <td class="px-3 py-3">{{ u.email }}</td>
            <td class="px-3 py-3">
              <StatusBadge :label="u.role" :type="badgesRole[u.role_code] ?? 'gray'" />
              <span v-if="u.chantiers_actifs" class="ml-2 text-xs text-slate-400">{{ u.chantiers_actifs }} chantier(s)</span>
            </td>
            <td class="px-3 py-3">
              <div class="flex flex-wrap gap-1">
                <StatusBadge :label="u.actif ? 'Actif' : 'Désactivé'" :type="u.actif ? 'success' : 'danger'" />
                <StatusBadge v-if="u.doit_changer_mot_de_passe" label="Mot de passe temporaire" type="warning" />
              </div>
            </td>
            <td class="px-3 py-3">
              <div class="flex justify-end gap-3 text-slate-500">
                <button @click="ouvrirEdition(u)" title="Modifier" class="hover:text-blue-600"><Pencil :size="16" /></button>
                <template v-if="u.id !== moiId">
                  <button @click="reinitialiser(u)" title="Réinitialiser le mot de passe" class="hover:text-orange-600">
                    <KeyRound :size="16" />
                  </button>
                  <button @click="basculer(u)" :title="u.actif ? 'Désactiver' : 'Réactiver'" class="hover:text-red-600">
                    <Power :size="16" />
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
      <form @submit.prevent="enregistrer" class="space-y-4 p-6">
        <h2 class="text-lg font-semibold text-blue-950">{{ editing ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur' }}</h2>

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
          <select id="role" v-model="form.role_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">
            <option value="">Choisir...</option>
            <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.nom }}</option>
          </select>
          <InputError class="mt-1" :message="form.errors.role_id" />
        </div>

        <p v-if="!editing" class="rounded-lg bg-blue-50 p-3 text-xs text-blue-800">
          Un mot de passe temporaire sera généré et affiché une seule fois. L'utilisateur devra le changer à sa première connexion.
        </p>

        <div class="flex justify-end gap-3 pt-2">
          <SecondaryButton type="button" @click="show = false">Annuler</SecondaryButton>
          <PrimaryButton :disabled="form.processing">{{ editing ? 'Enregistrer' : 'Créer le compte' }}</PrimaryButton>
        </div>
      </form>
    </Modal>

    <!-- Mot de passe temporaire -->
    <Modal :show="!!secret" max-width="md" @close="secret = null">
      <div v-if="secret" class="space-y-4 p-6">
        <h2 class="text-lg font-semibold text-blue-950">Mot de passe temporaire</h2>
        <p class="text-sm text-slate-600">
          Communiquez ces identifiants à l'utilisateur. Ce mot de passe <strong>ne sera plus affiché</strong> :
          il devra le remplacer dès sa première connexion.
        </p>
        <div class="space-y-2 rounded-xl bg-slate-50 p-4 text-sm">
          <p><span class="text-slate-500">Email :</span> <span class="font-medium">{{ secret.email }}</span></p>
          <p>
            <span class="text-slate-500">Mot de passe :</span>
            <span class="select-all font-mono text-base font-semibold text-blue-950">{{ secret.valeur }}</span>
          </p>
        </div>
        <div class="flex justify-end gap-3">
          <button type="button" @click="copier"
            class="flex items-center gap-2 rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium hover:bg-slate-200">
            <component :is="copie ? Check : Copy" :size="16" /> {{ copie ? 'Copié' : 'Copier' }}
          </button>
          <PrimaryButton @click="secret = null">J'ai noté le mot de passe</PrimaryButton>
        </div>
      </div>
    </Modal>
  </AppLayout>
</template>