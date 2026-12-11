<script setup>
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

defineProps({ canResetPassword: { type: Boolean, default: true }, status: String })

const form = useForm({ email: '', password: '', remember: true })
const showPassword = ref(false)
const submit = () => form.post(route('login'), { onFinish: () => form.reset('password') })
</script>

<template>
  <Head title="Connexion" />
  <main class="login-page relative isolate min-h-screen overflow-hidden bg-slate-950">
    <div class="absolute inset-0 -z-20 bg-cover bg-center" style="background-image: url('/images/login-bg.jpg')" aria-hidden="true"></div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-[#061b3d]/75 via-[#0b2a55]/45 to-[#102f67]/65" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -left-32 -top-40 -z-10 h-[28rem] w-[28rem] rounded-full bg-blue-400/20 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-48 right-0 -z-10 h-[32rem] w-[32rem] rounded-full bg-sky-400/20 blur-3xl" aria-hidden="true"></div>

    <div class="login-shell mx-auto grid min-h-screen w-full max-w-7xl items-center gap-8 px-5 py-5 sm:px-8 sm:py-7 lg:grid-cols-[minmax(0,1fr)_minmax(28rem,0.9fr)] lg:gap-12 lg:px-12 xl:gap-16">
      <section class="hidden max-w-xl text-white lg:block" aria-label="Présentation de BatiStock">
        <div class="mb-6 inline-flex items-center gap-3 rounded-2xl border border-white/20 bg-white/10 px-4 py-3 shadow-lg shadow-slate-950/10 backdrop-blur-md">
          <img src="/images/logo.png" alt="" class="h-14 w-auto object-contain" />
          <span class="h-10 w-px bg-white/25"></span>
          <span class="text-xs font-semibold uppercase leading-5 tracking-[0.18em] text-blue-50">Gestion<br />des stocks</span>
        </div>
        <p class="mb-3 inline-flex items-center gap-2 rounded-full border border-sky-200/30 bg-sky-300/10 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.16em] text-sky-100">
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>Votre espace de travail
        </p>
        <h1 class="max-w-lg text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">Managez vos stocks autrement<br /><span class="text-sky-200">Construisez sereinement.</span></h1>
        <p class="mt-4 max-w-md text-base leading-7 text-blue-50/85 xl:text-lg">Gérez vos matériaux, vos commandes et vos livraisons depuis un seul espace, pensé pour le terrain.</p>
        <ul class="login-features mt-6 grid max-w-lg gap-3 sm:grid-cols-2">
          <li class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/10 p-4"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-sky-200" aria-hidden="true">▧</span><span class="text-sm font-medium leading-5">Stocks en temps réel</span></li>
          <li class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/10 p-4"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-sky-200" aria-hidden="true">↗</span><span class="text-sm font-medium leading-5">Suivi des livraisons</span></li>
          <li class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/10 p-4 sm:col-span-2"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-sky-200" aria-hidden="true">✓</span><span class="text-sm font-medium leading-5">Un suivi clair des commandes et des demandes de chantier</span></li>
        </ul>
      </section>

      <section class="login-card mx-auto w-full max-w-lg rounded-3xl border border-blue-100 bg-blue-50/95 p-6 shadow-2xl shadow-slate-950/25 transition duration-300 ease-out hover:-translate-y-1 hover:border-blue-200 hover:bg-blue-50 hover:shadow-blue-950/20 sm:p-9 lg:p-10" aria-label="Connexion">
        <div class="mb-5 lg:hidden"><img src="/images/logo.png" alt="BatiStock" class="h-12 w-auto object-contain" /></div>
        <div class="mb-6"><h2 class="mt-1.5 text-3xl font-semibold tracking-tight text-[#102A4C]">Connectez-vous</h2><p class="mt-2 text-base leading-6 text-slate-500">Accédez à votre espace BatiStock avec vos identifiants.</p></div>
        <div v-if="status" role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ status }}</div>
        <div v-if="form.errors.email" role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ form.errors.email }}</div>

        <form class="space-y-4" @submit.prevent="submit">
          <div><label for="email" class="mb-2 block text-sm font-medium text-slate-700">Adresse e-mail</label><div class="group flex h-14 items-center gap-3 rounded-xl border bg-slate-50 px-4 transition focus-within:border-blue-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-blue-500/10" :class="form.errors.email ? 'border-red-400' : 'border-slate-200'"><span aria-hidden="true" class="text-slate-400">✉</span><input id="email" v-model="form.email" type="email" autocomplete="username" required autofocus placeholder="nom@entreprise.com" class="h-full w-full border-0 bg-transparent p-0 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0" /></div><p v-if="form.errors.email" role="alert" class="mt-2 text-sm text-red-600">{{ form.errors.email }}</p></div>
          <div><div class="mb-2 flex items-center justify-between"><label for="password" class="block text-sm font-medium text-slate-700">Mot de passe</label><Link v-if="canResetPassword" :href="route('password.request')" class="text-sm font-semibold text-blue-700 hover:underline">Mot de passe oublié ?</Link></div>
            <div class="group flex h-14 items-center gap-3 rounded-xl border bg-slate-50 px-4 transition focus-within:border-blue-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-blue-500/10" :class="form.errors.password ? 'border-red-400' : 'border-slate-200'"><span aria-hidden="true" class="text-slate-400">●</span><input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" required placeholder="Votre mot de passe" class="h-full w-full border-0 bg-transparent p-0 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"/><button type="button" class="rounded-lg px-2 py-1 text-xs text-slate-500 hover:bg-slate-200" :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" @click="showPassword = !showPassword">{{ showPassword ? 'Masquer' : 'Afficher' }}</button></div><p v-if="form.errors.password" role="alert" class="mt-2 text-sm text-red-600">{{ form.errors.password }}</p></div>
          <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-slate-600"><input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-2 focus:ring-blue-500/30"/>Se souvenir de moi</label>
          <button type="submit" :disabled="form.processing" class="btn-gradient flex h-14 w-full items-center justify-center rounded-xl px-5 text-sm font-semibold shadow-lg shadow-blue-950/10 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-500/30 disabled:cursor-wait disabled:opacity-70">{{ form.processing ? 'Connexion en cours…' : 'Se connecter' }}</button>
        </form>
        <p class="mt-5 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">Connexion sécurisée à votre espace BatiStock</p>
      </section>
    </div>
  </main>
</template>

<style scoped>
@media (min-width: 1024px) and (max-height: 760px) {
  .login-shell {
    padding-top: 1rem;
    padding-bottom: 1rem;
    gap: 2rem;
  }

  .login-features {
    display: none;
  }

  .login-card {
    padding: 1.5rem;
  }
}

@media (max-height: 680px) {
  .login-shell {
    padding-top: 0.75rem;
    padding-bottom: 0.75rem;
  }

  .login-card {
    padding-top: 1.25rem;
    padding-bottom: 1.25rem;
  }
}
</style>
