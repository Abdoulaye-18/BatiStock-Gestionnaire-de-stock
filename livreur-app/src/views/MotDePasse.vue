<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { KeyRound } from 'lucide-vue-next'
import { changerMotDePasse } from '../store'
import { ApiError, ReseauError } from '../api'

const router = useRouter()
const actuel = ref('')
const nouveau = ref('')
const confirmation = ref('')
const erreur = ref('')
const envoi = ref(false)

async function valider() {
  erreur.value = ''

  if (nouveau.value !== confirmation.value) { erreur.value = 'Les deux mots de passe ne sont pas identiques.'; return }

  envoi.value = true

  try {
    await changerMotDePasse(actuel.value, nouveau.value, confirmation.value)
    router.replace({ name: 'accueil' })
  } catch (e) {
    erreur.value = e instanceof ReseauError ? 'Connexion impossible : vérifiez votre réseau.' : e instanceof ApiError ? e.message : 'Une erreur est survenue.'
  } finally {
    envoi.value = false
  }
}
</script>

<template>
  <div class="min-h-full">
    <div class="degrade zone-haute rounded-b-[2rem] px-6 pb-10 pt-14 text-white">
      <KeyRound :size="30" class="mb-3" />
      <h1 class="text-2xl font-bold">Nouveau mot de passe</h1>
      <p class="mt-1 text-sm text-blue-100">Choisissez un mot de passe personnel pour continuer.</p>
    </div>

    <form @submit.prevent="valider" class="-mt-6 px-5 pb-10">
      <div class="carte space-y-4 p-5 shadow-lg">
        <div>
          <label class="etiquette" for="a">Mot de passe actuel</label>
          <input id="a" v-model="actuel" type="password" autocomplete="current-password" required class="champ" />
        </div>
        <div>
          <label class="etiquette" for="n">Nouveau mot de passe</label>
          <input id="n" v-model="nouveau" type="password" autocomplete="new-password" required minlength="8" class="champ" />
          <p class="mt-1 text-xs text-doux">8 caractères minimum.</p>
        </div>
        <div>
          <label class="etiquette" for="c">Confirmer</label>
          <input id="c" v-model="confirmation" type="password" autocomplete="new-password" required class="champ" />
        </div>

        <p v-if="erreur" class="erreur">{{ erreur }}</p>

        <button type="submit" class="btn btn-primaire" :disabled="envoi">{{ envoi ? 'Enregistrement…' : 'Enregistrer' }}</button>
      </div>
    </form>
  </div>
</template>