<script setup>
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import { TriangleAlert } from 'lucide-vue-next'
import AppLayout from '@/Layouts/AppLayout.vue'
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue'
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue'

defineProps({ mustVerifyEmail: Boolean, status: String })

const obligatoire = computed(() => usePage().props.auth.user.doit_changer_mot_de_passe)
</script>

<template>
  <Head title="Mon profil" />
  <AppLayout>
    <h1 class="text-2xl font-bold text-[#102A4C]">Mon profil</h1>
    <p class="mb-6 text-sm text-[#64748B]">Vos informations et votre mot de passe</p>

    <div v-if="obligatoire" class="mb-6 flex items-start gap-3 rounded-2xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-800">
      <TriangleAlert :size="17" class="mt-0.5 shrink-0 text-orange-500" />
      <p>
        Votre mot de passe est <strong>temporaire</strong>. Choisissez un nouveau mot de passe personnel
        pour accéder à l'application.
      </p>
    </div>

    <div class="max-w-2xl space-y-5">
      <div v-if="!obligatoire" class="rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
        <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" />
      </div>
      <div class="rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-sm">
        <UpdatePasswordForm :must-change="obligatoire" />
      </div>
    </div>
  </AppLayout>
</template>
