<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { Mail, Lock, LogIn, Eye, EyeOff } from 'lucide-vue-next'
import { connexion, demarrerSurveillance, etat } from '../store'
import { ApiError, ReseauError } from '../api'

const router = useRouter()
const base = import.meta.env.BASE_URL
const email = ref('')
const motDePasse = ref('')
const voir = ref(false)
const erreur = ref('')
const envoi = ref(false)

async function valider() {
  erreur.value = ''
  envoi.value = true

  try {
    const doitChanger = await connexion(email.value.trim(), motDePasse.value)
    demarrerSurveillance()
    router.replace({ name: doitChanger ? 'mot-de-passe' : 'accueil' })
  } catch (e) {
    erreur.value = e instanceof ReseauError
      ? 'Connexion impossible : vérifiez votre réseau.'
      : e instanceof ApiError ? e.message : 'Une erreur est survenue.'
  } finally {
    envoi.value = false
  }
}
</script>

<template>
  <div class="flex min-h-full flex-col">
    <div class="degrade zone-haute relative overflow-hidden rounded-b-[2.5rem] px-6 pb-16 pt-12 text-white">
      <img :src="`${base}logo.png`" alt="BatiStock" class="relative mb-5 h-11 w-auto object-contain brightness-0 invert" />
      <p class="relative text-sm font-medium tracking-wide text-blue-100">Espace livreur</p>
    </div>

    <form @submit.prevent="valider" class="relative z-10 -mt-9 space-y-4 px-5 pb-10">
      <div class="carte space-y-5 p-5 sm:p-6">
        <div>
          <h2 class="text-xl font-bold tracking-tight text-marine">Connexion</h2>
          <p class="mt-1 text-sm text-doux">Accédez à votre espace de livraison.</p>
        </div>

        <div>
          <label class="etiquette" for="email">Adresse e-mail</label>
          <div class="relative">
            <Mail :size="18" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input id="email" v-model="email" type="email" inputmode="email" autocomplete="username" autocapitalize="none"
              required class="champ pl-11" placeholder="vous@batistock.com" />
          </div>
        </div>

        <div>
          <label class="etiquette" for="mdp">Mot de passe</label>
          <div class="relative">
            <Lock :size="18" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
            <input id="mdp" v-model="motDePasse" :type="voir ? 'text' : 'password'" autocomplete="current-password"
              required class="champ pl-11 pr-12" placeholder="••••••••" />
            <button type="button" @click="voir = !voir" class="absolute right-3 top-1/2 -translate-y-1/2 p-1 text-slate-400">
              <component :is="voir ? EyeOff : Eye" :size="18" />
            </button>
          </div>
        </div>

        <p v-if="erreur" class="erreur">{{ erreur }}</p>
        <p v-if="!etat.enLigne" class="text-xs text-amber-600">Vous êtes hors ligne : la première connexion nécessite le réseau.</p>

        <button type="submit" class="btn btn-primaire" :disabled="envoi">
          <LogIn :size="18" /> {{ envoi ? 'Connexion…' : 'Se connecter' }}
        </button>
      </div>
    </form>
  </div>
</template>
