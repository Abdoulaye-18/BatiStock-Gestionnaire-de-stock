<script setup>
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import ReferentielPage from '@/Components/ReferentielPage.vue'

const props = defineProps({ vehicules: Array, types: Array, peutModifier: Boolean })

const fields = computed(() => [
  { key: 'immatriculation', label: 'Immatriculation' },
  {
    key: 'type', label: 'Type', type: 'select', required: true, default: 'Camion',
    options: props.types.map((t) => ({ value: t, label: t })),
  },
  { key: 'capacite_kg', label: 'Charge utile (kg)', display: 'capacite_label' },
  {
    key: 'disponible', label: 'Disponibilité', type: 'select', required: true, default: 1, display: 'disponible_label',
    options: [{ value: 1, label: 'Disponible' }, { value: 0, label: 'Indisponible (panne, maintenance)' }],
  },
])
</script>

<template>
  <Head title="Véhicules" />
  <AppLayout>
    <ReferentielPage title="Véhicules" subtitle="Flotte de livraison et disponibilité" base="vehicules"
      :rows="vehicules" :fields="fields" :can-edit="peutModifier" />
  </AppLayout>
</template>