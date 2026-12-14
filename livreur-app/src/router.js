import { createRouter, createWebHashHistory } from 'vue-router'
import { estConnecte, etat } from './store'
import { watch } from 'vue'
import Connexion from './views/Connexion.vue'
import MotDePasse from './views/MotDePasse.vue'
import Accueil from './views/Accueil.vue'
import Livraison from './views/Livraison.vue'
import Terminer from './views/Terminer.vue'
import Notifications from './views/Notifications.vue'
import Profil from './views/Profil.vue'

// Mode "hash" : aucun réglage serveur nécessaire (adresse du type /livreur/#/livraison/5)
export const router = createRouter({
  history: createWebHashHistory(),
  routes: [
    { path: '/connexion', name: 'connexion', component: Connexion, meta: { public: true } },
    { path: '/mot-de-passe', name: 'mot-de-passe', component: MotDePasse },
    { path: '/', name: 'accueil', component: Accueil, meta: { menu: true } },
    { path: '/livraison/:id', name: 'livraison', component: Livraison, props: true },
    { path: '/livraison/:id/terminer', name: 'terminer', component: Terminer, props: true },
    { path: '/notifications', name: 'notifications', component: Notifications, meta: { menu: true } },
    { path: '/profil', name: 'profil', component: Profil, meta: { menu: true } },
    { path: '/:rien(.*)*', redirect: '/' },
  ],
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach((to) => {
  if (!to.meta.public && !estConnecte()) return { name: 'connexion' }
  if (to.name === 'connexion' && estConnecte()) return { name: 'accueil' }
  return true
})

// Si la session expire, retour à la connexion
watch(() => etat.utilisateur, (u) => {
  if (!u && router.currentRoute.value.name !== 'connexion') router.replace({ name: 'connexion' })
})