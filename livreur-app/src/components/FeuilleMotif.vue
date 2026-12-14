<script setup>
import { ref } from 'vue'
import { X } from 'lucide-vue-next'

const props = defineProps({
  titre: String,
  texte: String,
  bouton: { type: String, default: 'Confirmer' },
  style: { type: String, default: 'btn-danger' },
  suggestions: { type: Array, default: () => [] },
})
const emit = defineEmits(['valider', 'fermer'])

const motif = ref('')
const erreur = ref('')

function valider() {
  if (!motif.value.trim()) { erreur.value = 'Le motif est obligatoire.'; return }
  emit('valider', motif.value.trim())
}
</script>

<template>
  <div class="fixed inset-0 z-50 flex items-end bg-black/40" @click.self="emit('fermer')">
    <div class="zone-basse mx-auto w-full max-w-md rounded-t-3xl bg-white p-5 shadow-2xl">
      <div class="mb-3 flex items-start justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold text-marine">{{ titre }}</h2>
          <p v-if="texte" class="mt-1 text-sm text-doux">{{ texte }}</p>
        </div>
        <button @click="emit('fermer')" class="rounded-full bg-slate-100 p-2 text-doux"><X :size="18" /></button>
      </div>

      <div class="mb-3 flex flex-wrap gap-2">
        <button v-for="s in suggestions" :key="s" @click="motif = s; erreur = ''"
          class="rounded-full border px-3 py-1.5 text-xs font-medium transition"
          :class="motif === s ? 'border-azur bg-ciel text-azur' : 'border-trait bg-white text-doux'">
          {{ s }}
        </button>
      </div>

      <textarea v-model="motif" rows="3" class="champ" placeholder="Précisez le motif…" @input="erreur = ''"></textarea>
      <p v-if="erreur" class="mt-2 text-sm text-red-600">{{ erreur }}</p>

      <button @click="valider" class="btn mt-4" :class="style">{{ bouton }}</button>
    </div>
  </div>
</template>