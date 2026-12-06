<script setup>
import InputError from '@/Components/InputError.vue'
import InputLabel from '@/Components/InputLabel.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import TextInput from '@/Components/TextInput.vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'

defineProps({ mustVerifyEmail: Boolean, status: String })

const user = usePage().props.auth.user

const form = useForm({ name: user.name, email: user.email })
</script>

<template>
  <section>
    <header class="mb-5">
      <h2 class="text-sm font-semibold text-[#102A4C]">Informations personnelles</h2>
      <p class="mt-1 text-xs text-[#64748B]">Modifiez votre nom et votre adresse email.</p>
    </header>

    <form @submit.prevent="form.patch(route('profile.update'))" class="space-y-4">
      <div>
        <InputLabel for="name" value="Nom complet" />
        <TextInput id="name" type="text" class="mt-1 block w-full" v-model="form.name" required autofocus autocomplete="name" />
        <InputError class="mt-1" :message="form.errors.name" />
      </div>

      <div>
        <InputLabel for="email" value="Adresse email" />
        <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required autocomplete="username" />
        <InputError class="mt-1" :message="form.errors.email" />
      </div>

      <div v-if="mustVerifyEmail && user.email_verified_at === null">
        <p class="mt-2 rounded-xl border border-orange-200 bg-orange-50 p-3 text-xs text-orange-800">
          Votre adresse email n'est pas vérifiée.
          <Link :href="route('verification.send')" method="post" as="button"
            class="ml-1 font-semibold underline hover:text-orange-900">
            Renvoyer l'email de vérification.
          </Link>
        </p>
        <div v-show="status === 'verification-link-sent'" class="mt-2 text-xs font-medium text-emerald-600">
          Un nouveau lien de vérification a été envoyé à votre adresse email.
        </div>
      </div>

      <div class="flex items-center gap-4 pt-1">
        <PrimaryButton :disabled="form.processing">
          {{ form.processing ? 'Enregistrement…' : 'Enregistrer' }}
        </PrimaryButton>
        <Transition
          enter-active-class="transition ease-in-out duration-200"
          enter-from-class="opacity-0"
          leave-active-class="transition ease-in-out duration-200"
          leave-to-class="opacity-0"
        >
          <p v-if="form.recentlySuccessful" class="text-xs text-emerald-600">✓ Enregistré.</p>
        </Transition>
      </div>
    </form>
  </section>
</template>
