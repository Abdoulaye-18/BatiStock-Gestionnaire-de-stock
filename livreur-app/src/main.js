import '@fontsource-variable/inter'
import './style.css'
import { createApp } from 'vue'
import { registerSW } from 'virtual:pwa-register'
import App from './App.vue'
import { router } from './router'

// Mise à jour automatique de l'application quand une nouvelle version est publiée
registerSW({ immediate: true })

createApp(App).use(router).mount('#app')