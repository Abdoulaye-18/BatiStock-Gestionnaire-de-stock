<script setup>
import InputError from '@/Components/InputError.vue'
import InputLabel from '@/Components/InputLabel.vue'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import TextInput from '@/Components/TextInput.vue'
import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

defineProps({
  mustChange: { type: Boolean, default: false },
})

const passwordInput = ref(null)
const currentPasswordInput = ref(null)

const form = useForm({ current_password: '', password: '', password_confirmation: '' })

const updatePassword = () => {
  form.put(route('password.update'), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
    onError: () => {
      if (form.errors.password) {
        form.reset('password', 'password_confirmation')
        passwordInput.value.focus()
      }
      if (form.errors.current_password) {
        form.reset('current_password')
        currentPasswordInput.value.focus()
      }
    },
  })
}
</script>

<template>
  <section>
    <header class="mb-5">
      <h2 class="text-sm font-semibold text-[#102A4C]">
        {{ mustChange ? 'Choisissez votre mot de passe personnel' : 'Modifier le mot de passe' }}
      </h2>
      <p class="mt-1 text-xs text-[#64748B]">
        {{ mustChange
          ? 'Votre connexion avec le mot de passe temporaire est validée. Définissez maintenant un mot de passe différent.'
          : 'Utilisez un mot de passe long et aléatoire pour sécuriser votre compte.' }}
      </p>
    </header>

    <form @submit.prevent="updatePassword" class="space-y-4">
      <p v-if="mustChange" class="rounded-xl border border-blue-200 bg-[#EAF3FF] px-4 py-3 text-xs leading-5 text-[#315A8F]">
        Au moins 10 caractères, avec une majuscule, une minuscule et un chiffre. Ne réutilisez pas votre mot de passe temporaire.
      </p>

      <div v-if="!mustChange">
        <InputLabel for="current_password" value="Mot de passe actuel" />
        <TextInput id="current_password" ref="currentPasswordInput"
          v-model="form.current_password" type="password" class="mt-1 block w-full"
          autocomplete="current-password" />
        <InputError :message="form.errors.current_password" class="mt-1" />
      </div>

      <div>
        <InputLabel for="password" value="Nouveau mot de passe" />
        <TextInput id="password" ref="passwordInput"
          v-model="form.password" type="password" class="mt-1 block w-full"
          autocomplete="new-password" />
        <InputError :message="form.errors.password" class="mt-1" />
      </div>

      <div>
        <InputLabel for="password_confirmation" value="Confirmer le mot de passe" />
        <TextInput id="password_confirmation"
          v-model="form.password_confirmation" type="password" class="mt-1 block w-full"
          autocomplete="new-password" />
        <InputError :message="form.errors.password_confirmation" class="mt-1" />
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
          <p v-if="form.recentlySuccessful" class="text-xs text-emerald-600">✓ Mot de passe mis à jour.</p>
        </Transition>
      </div>
    </form>
  </section>
</template>
