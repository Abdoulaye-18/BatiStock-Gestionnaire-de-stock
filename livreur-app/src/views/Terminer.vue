<script setup>
import { computed, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ChevronLeft, Minus, Plus, Camera, CheckCircle2, X } from 'lucide-vue-next'
import { livraisonParId, executer } from '../store'
import { compresserImage } from '../utils'

const props = defineProps({ id: String })
const router = useRouter()

const l = computed(() => livraisonParId(props.id))

const lignes = reactive(
  (l.value?.lignes ?? []).map((x) => ({ id: x.id, article: x.article, unite: x.unite, prevue: x.qte_prevue, livree: x.qte_prevue, motif: '' })),
)
const receptionnaire = ref('')
const observation = ref('')
const photo = ref(null)
const apercu = ref(null)
const entreeFichier = ref(null)
const erreur = ref('')
const envoi = ref(false)

const total = computed(() => lignes.reduce((s, x) => s + x.livree, 0))
const ecarts = computed(() => lignes.some((x) => x.livree < x.prevue))

const motifsRapides = ['Client a refusé', 'Matériel endommagé', 'Quantité insuffisante sur le camion', 'Client a réduit sa commande']

function changer(x, delta) {
  x.livree = Math.min(x.prevue, Math.max(0, (Number(x.livree) || 0) + delta))
}

function borner(x) {
  x.livree = Math.min(x.prevue, Math.max(0, Math.floor(Number(x.livree) || 0)))
}

async function photoChoisie(e) {
  const fichier = e.target.files?.[0]
  e.target.value = ''
  if (!fichier) return
  photo.value = await compresserImage(fichier)
  apercu.value = URL.createObjectURL(photo.value)
}

function retirerPhoto() {
  photo.value = null
  apercu.value = null
}

async function valider() {
  erreur.value = ''

  if (total.value === 0) { erreur.value = "Aucune quantité livrée : utilisez « Échec » sur la page précédente."; return }

  const manquant = lignes.find((x) => x.livree < x.prevue && !x.motif.trim())
  if (manquant) { erreur.value = `Indiquez le motif de l'écart pour « ${manquant.article} ».`; return }

  if (!receptionnaire.value.trim()) { erreur.value = 'Indiquez le nom de la personne qui a réceptionné.'; return }

  envoi.value = true

  await executer(l.value, 'terminer', {
    receptionnaire: receptionnaire.value.trim(),
    observation: observation.value.trim() || null,
    lignes: lignes.map((x) => ({ id: x.id, qte_livree: x.livree, motif_ecart: x.livree < x.prevue ? x.motif.trim() : null })),
  }, photo.value)

  router.replace({ name: 'livraison', params: { id: l.value.id } })
}
</script>

<template>
  <div v-if="l" class="pb-10">
    <header class="degrade zone-haute rounded-b-[2rem] px-5 pb-10 pt-6 text-white">
      <button @click="router.back()" class="mb-3 flex items-center gap-1 text-sm text-blue-100"><ChevronLeft :size="18" /> Retour</button>
      <p class="text-sm text-blue-200">{{ l.numero }}</p>
      <h1 class="text-2xl font-bold">Confirmer la remise</h1>
      <p class="mt-1 text-sm text-blue-100">{{ l.destinataire }}</p>
    </header>

    <div class="-mt-5 space-y-4 px-5">
      <div class="carte space-y-4 p-4 shadow-md">
        <p class="text-sm font-semibold text-marine">Quantités réellement livrées</p>

        <div v-for="x in lignes" :key="x.id" class="space-y-2">
          <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
              <p class="truncate text-sm font-medium text-encre">{{ x.article }}</p>
              <p class="text-xs text-doux">Prévu : {{ x.prevue }} {{ x.unite }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
              <button @click="changer(x, -1)" class="flex h-10 w-10 items-center justify-center rounded-xl border border-[#D7E3F3] bg-white text-azur active:scale-90"><Minus :size="18" /></button>
              <input v-model.number="x.livree" @blur="borner(x)" type="number" inputmode="numeric" min="0" :max="x.prevue"
                class="h-10 w-16 rounded-xl border border-[#D7E3F3] bg-[#F8FBFF] text-center text-base font-bold text-marine focus:border-azur focus:outline-none" />
              <button @click="changer(x, 1)" class="flex h-10 w-10 items-center justify-center rounded-xl border border-[#D7E3F3] bg-white text-azur active:scale-90"><Plus :size="18" /></button>
            </div>
          </div>

          <div v-if="x.livree < x.prevue" class="rounded-xl bg-orange-50 p-3">
            <p class="mb-2 text-xs font-medium text-orange-800">Motif de l'écart ({{ x.prevue - x.livree }} non livré)</p>
            <div class="mb-2 flex flex-wrap gap-1.5">
              <button v-for="m in motifsRapides" :key="m" @click="x.motif = m"
                class="rounded-full border px-2.5 py-1 text-[11px] font-medium"
                :class="x.motif === m ? 'border-orange-500 bg-white text-orange-700' : 'border-orange-200 bg-orange-50 text-orange-700'">{{ m }}</button>
            </div>
            <input v-model="x.motif" class="champ !py-2.5 text-sm" placeholder="Motif de l'écart" />
          </div>
        </div>
      </div>

      <div class="carte space-y-4 p-4">
        <div>
          <label class="etiquette" for="rec">Réceptionné par</label>
          <input id="rec" v-model="receptionnaire" class="champ" placeholder="Nom de la personne" autocomplete="off" />
        </div>
        <div>
          <label class="etiquette" for="obs">Observation (facultatif)</label>
          <textarea id="obs" v-model="observation" rows="2" class="champ" placeholder="Remarque éventuelle"></textarea>
        </div>

        <div>
          <p class="etiquette">Photo de preuve (recommandée)</p>
          <div v-if="apercu" class="relative">
            <img :src="apercu" alt="Aperçu" class="w-full rounded-xl border border-trait object-cover" />
            <button @click="retirerPhoto" class="absolute right-2 top-2 rounded-full bg-black/60 p-1.5 text-white"><X :size="16" /></button>
          </div>
          <button v-else @click="entreeFichier.click()" class="btn btn-clair !py-3 text-sm"><Camera :size="16" /> Prendre une photo</button>
          <input ref="entreeFichier" type="file" accept="image/*" capture="environment" class="hidden" @change="photoChoisie" />
        </div>
      </div>

      <p v-if="erreur" class="erreur">{{ erreur }}</p>

      <button @click="valider" :disabled="envoi" class="btn btn-succes">
        <CheckCircle2 :size="20" /> {{ ecarts ? 'Valider la livraison partielle' : 'Valider la livraison' }}
      </button>
    </div>
  </div>

  <div v-else class="px-5 pt-20 text-center text-doux">Livraison introuvable.</div>
</template>