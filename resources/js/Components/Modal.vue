<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'

const props = defineProps({
  show:      { type: Boolean, default: false },
  maxWidth:  { type: String, default: '2xl' },
  closeable: { type: Boolean, default: true },
})

const emit = defineEmits(['close'])
const dialog = ref()
const showSlot = ref(props.show)

watch(() => props.show, () => {
  if (props.show) {
    document.body.style.overflow = 'hidden'
    showSlot.value = true
    dialog.value?.showModal()
  } else {
    document.body.style.overflow = ''
    setTimeout(() => {
      dialog.value?.close()
      showSlot.value = false
    }, 200)
  }
})

const close = () => { if (props.closeable) emit('close') }

const closeOnEscape = (e) => {
  if (e.key === 'Escape') { e.preventDefault(); if (props.show) close() }
}

onMounted(() => document.addEventListener('keydown', closeOnEscape))
onUnmounted(() => { document.removeEventListener('keydown', closeOnEscape); document.body.style.overflow = '' })

const maxWidthClass = computed(() => ({
  sm: 'sm:max-w-sm', md: 'sm:max-w-md', lg: 'sm:max-w-lg',
  xl: 'sm:max-w-xl', '2xl': 'sm:max-w-2xl',
})[props.maxWidth])
</script>

<template>
  <dialog class="z-50 m-0 min-h-full min-w-full overflow-y-auto bg-transparent backdrop:bg-transparent" ref="dialog">
    <div class="fixed inset-0 z-50 overflow-y-auto px-4 py-6 sm:px-0" scroll-region>

      <!-- Overlay -->
      <Transition
        enter-active-class="ease-out duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100"
        leave-active-class="ease-in duration-150" leave-from-class="opacity-100" leave-to-class="opacity-0"
      >
        <div v-show="show" class="fixed inset-0 transform transition-all" @click="close">
          <div class="absolute inset-0 bg-[#102A4C]/50 backdrop-blur-sm" />
        </div>
      </Transition>

      <!-- Dialogue -->
      <Transition
        enter-active-class="ease-out duration-200"
        enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        enter-to-class="opacity-100 translate-y-0 sm:scale-100"
        leave-active-class="ease-in duration-150"
        leave-from-class="opacity-100 translate-y-0 sm:scale-100"
        leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
      >
        <div v-show="show"
          class="modal-panel relative mb-6 transform overflow-hidden rounded-2xl border border-[#D5E3F5] bg-gradient-to-br from-white via-white to-[#F3F8FF] shadow-[0_24px_80px_rgba(16,42,76,0.28)] transition-all before:pointer-events-none before:absolute before:inset-x-0 before:top-0 before:h-1 before:bg-gradient-to-r before:from-[#102A4C] before:to-[#1265D8] before:content-[''] sm:mx-auto sm:w-full"
          :class="maxWidthClass">
          <slot v-if="showSlot" />
        </div>
      </Transition>
    </div>
  </dialog>
</template>
