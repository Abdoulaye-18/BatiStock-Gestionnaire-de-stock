<script setup>
import { ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { Plus, Pencil, Trash2 } from 'lucide-vue-next'
import Modal from '@/Components/Modal.vue'
import TextInput from '@/Components/TextInput.vue'
import InputLabel from '@/Components/InputLabel.vue'
import InputError from '@/Components/InputError.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

const props = defineProps({
  title: String,
  subtitle: String,
  base: String,
  rows: Array,
  fields: Array,
  canEdit: Boolean,
  canCreate: { type: Boolean, default: null },
  canDelete: { type: Boolean, default: true },
})

const peutCreer = props.canCreate ?? props.canEdit

const show = ref(false)
const editing = ref(null)
const form = useForm(Object.fromEntries(props.fields.map((f) => [f.key, f.default ?? ''])))

function openCreate() {
  editing.value = null
  form.reset()
  form.clearErrors()
  show.value = true
}

function openEdit(row) {
  editing.value = row
  form.clearErrors()
  props.fields.forEach((f) => (form[f.key] = row[f.key] ?? ''))
  show.value = true
}

function submit() {
  const opts = { preserveScroll: true, onSuccess: () => { show.value = false; form.reset() } }
  editing.value
    ? form.put(route(`${props.base}.update`, editing.value.id), opts)
    : form.post(route(`${props.base}.store`), opts)
}

function remove(row) {
  if (confirm(`Supprimer « ${row[props.fields[0]?.display ?? props.fields[0]?.key] ?? 'cet élément'} » ?`)) {
    router.delete(route(`${props.base}.destroy`, row.id), { preserveScroll: true })
  }
}
</script>

<template>
  <!-- En-tête de page -->
  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold text-[#102A4C]">{{ title }}</h1>
      <p class="text-sm text-[#64748B]">{{ subtitle }}</p>
    </div>
    <button v-if="peutCreer" @click="openCreate"
      class="btn-gradient inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200">
      <Plus :size="15" /> Nouveau
    </button>
  </div>

  <!-- Tableau -->
  <div class="app-table overflow-x-auto rounded-2xl border border-[#DCE8F7] bg-white shadow-sm">
    <table class="w-full text-left text-sm">
      <thead>
        <tr class="border-b border-[#E2E8F0] bg-[#F5F8FC]">
          <th v-for="f in fields" :key="f.key"
            class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-[#64748B]">
            {{ f.label }}
          </th>
          <th v-if="canEdit" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-[#64748B]">
            Actions
          </th>
        </tr>
      </thead>
      <tbody class="divide-y divide-[#E2E8F0]">
        <tr v-for="row in rows" :key="row.id" class="transition hover:bg-[#F5F8FC]">
          <td v-for="f in fields" :key="f.key" class="px-4 py-3 text-[#172B4D]">
            {{ row[f.display ?? f.key] || '-' }}
          </td>
          <td v-if="canEdit" class="px-4 py-3">
            <div class="flex justify-end gap-2">
              <button @click="openEdit(row)" title="Modifier"
                class="rounded-lg p-1.5 text-[#64748B] transition hover:bg-[#EAF3FF] hover:text-[#1265D8]">
                <Pencil :size="15" />
              </button>
              <button v-if="canDelete" @click="remove(row)" title="Supprimer"
                class="rounded-lg p-1.5 text-[#64748B] transition hover:bg-red-50 hover:text-red-600">
                <Trash2 :size="15" />
              </button>
            </div>
          </td>
        </tr>
        <tr v-if="!rows.length">
          <td :colspan="fields.length + (canEdit ? 1 : 0)"
            class="px-4 py-10 text-center text-sm text-[#64748B]">
            Aucun élément enregistré.
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Modal formulaire -->
  <Modal :show="show" max-width="md" @close="show = false">
    <form @submit.prevent="submit" class="p-6">
      <h2 class="mb-5 text-base font-semibold text-[#102A4C]">{{ editing ? 'Modifier' : 'Nouveau' }}</h2>
      <div class="space-y-4">
        <div v-for="f in fields" :key="f.key">
          <InputLabel :for="f.key" :value="f.label" />
          <select v-if="f.type === 'select'" :id="f.key" v-model="form[f.key]"
            class="mt-1 block w-full rounded-xl border-[#E2E8F0] text-sm text-[#172B4D] shadow-sm focus:border-[#1265D8] focus:ring-2 focus:ring-blue-100">
            <option v-if="!f.required" value="">Aucun</option>
            <option v-for="o in f.options" :key="o.value" :value="o.value">{{ o.label }}</option>
          </select>
          <TextInput v-else :id="f.key" v-model="form[f.key]" class="mt-1 block w-full" />
          <InputError class="mt-1" :message="form.errors[f.key]" />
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
</template>
