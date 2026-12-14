// État de l'application, cache local, file d'attente hors-ligne et synchronisation
import { reactive } from 'vue'
import { get as idbGet, set as idbSet, del as idbDel } from 'idb-keyval'
import { api, ApiError, ReseauError, getToken, setToken, onSessionExpiree } from './api'
import { uuid } from './utils'

const lire = (cle, defaut) => {
  try { return JSON.parse(localStorage.getItem(cle)) ?? defaut } catch { return defaut }
}
const ecrire = (cle, valeur) => localStorage.setItem(cle, JSON.stringify(valeur))

export const LIBELLES = {
  planifiee: 'Planifiée',
  en_cours: 'En cours',
  livree: 'Livrée',
  partiellement_livree: 'Partiellement livrée',
  echouee: 'Échouée',
  reportee: 'Reportée',
}
export const STATUTS_ACTIFS = ['planifiee', 'en_cours', 'reportee']
export const STATUTS_TERMINES = ['livree', 'partiellement_livree', 'echouee']

export const etat = reactive({
  utilisateur: lire('bs_user', null),
  livraisons: lire('bs_livraisons', []),
  notifications: lire('bs_notifs', { non_lues: 0, data: [] }),
  synchroLe: lire('bs_synchro', null),
  conflits: lire('bs_conflits', []),
  enAttente: [], // résumé de la file : { uuid, livraisonId, action }
  enLigne: navigator.onLine,
  chargement: false,
  synchroEnCours: false,
})

const sauverLivraisons = () => ecrire('bs_livraisons', etat.livraisons)

// ---------- Session ----------

onSessionExpiree(() => {
  etat.utilisateur = null
  localStorage.removeItem('bs_user')
})

export const estConnecte = () => !!getToken() && !!etat.utilisateur

export async function connexion(email, motDePasse) {
  const nomAppareil = /android|iphone|ipad/i.test(navigator.userAgent) ? 'telephone' : 'navigateur'
  const rep = await api.post('/connexion', { email, password: motDePasse, device_name: nomAppareil }, null, { authentifie: false })

  setToken(rep.token)
  etat.utilisateur = rep.utilisateur
  ecrire('bs_user', rep.utilisateur)

  return rep.doit_changer_mot_de_passe
}

export async function changerMotDePasse(actuel, nouveau, confirmation) {
  await api.post('/mot-de-passe', {
    mot_de_passe_actuel: actuel,
    mot_de_passe: nouveau,
    mot_de_passe_confirmation: confirmation,
  })
}

export async function deconnexion() {
  try { await api.post('/deconnexion') } catch { /* hors ligne : on déconnecte quand même */ }

  setToken(null)
  etat.utilisateur = null
  etat.livraisons = []
  etat.notifications = { non_lues: 0, data: [] }
  etat.conflits = []
  etat.enAttente = []
  ;['bs_user', 'bs_livraisons', 'bs_notifs', 'bs_synchro', 'bs_conflits'].forEach((c) => localStorage.removeItem(c))
  await idbDel('file')
}

export async function changerDisponibilite(disponible) {
  const rep = await api.patch('/disponibilite', { disponible })
  etat.utilisateur = rep.utilisateur
  ecrire('bs_user', rep.utilisateur)
}

// ---------- Lecture des données ----------

export const livraisonParId = (id) => etat.livraisons.find((l) => l.id === Number(id))
export const estEnAttente = (id) => etat.enAttente.some((o) => o.livraisonId === Number(id))

export async function rafraichir() {
  if (!getToken() || etat.chargement) return

  etat.chargement = true

  try {
    const [actives, terminees, notifs] = await Promise.all([
      api.get('/livraisons'),
      api.get('/livraisons?scope=terminees'),
      api.get('/notifications'),
    ])

    // Une livraison avec des actions non envoyées garde sa version locale (sinon elle "revient en arrière")
    const enAttente = new Set(etat.enAttente.map((o) => o.livraisonId))
    const locales = new Map(etat.livraisons.map((l) => [l.id, l]))
    const serveur = [...actives.data, ...terminees.data]

    const fusion = serveur.map((l) => (enAttente.has(l.id) && locales.has(l.id) ? locales.get(l.id) : l))

    for (const [id, l] of locales) {
      if (enAttente.has(id) && !serveur.some((s) => s.id === id)) fusion.push(l)
    }

    etat.livraisons = fusion
    etat.notifications = notifs
    etat.synchroLe = new Date().toISOString()
    etat.enLigne = true

    sauverLivraisons()
    ecrire('bs_notifs', notifs)
    ecrire('bs_synchro', etat.synchroLe)
  } catch (e) {
    if (e instanceof ReseauError) etat.enLigne = false
  } finally {
    etat.chargement = false
  }
}

export async function toutLire() {
  await api.post('/notifications/lues')
  etat.notifications = {
    non_lues: 0,
    data: etat.notifications.data.map((n) => ({ ...n, lu: true })),
  }
  ecrire('bs_notifs', etat.notifications)
}

// ---------- File d'attente hors-ligne ----------

let verrou = Promise.resolve()
const avecVerrou = (fn) => {
  const suite = verrou.then(fn, fn)
  verrou = suite.catch(() => {})
  return suite
}

const lireFile = async () => (await idbGet('file')) ?? []

async function ecrireFile(file) {
  await idbSet('file', file)
  etat.enAttente = file.map((o) => ({ uuid: o.uuid, livraisonId: o.livraisonId, action: o.action }))
}

export const chargerFile = () => avecVerrou(async () => ecrireFile(await lireFile()))

const enfiler = (op) => avecVerrou(async () => ecrireFile([...(await lireFile()), op]))
const retirer = (id) => avecVerrou(async () => ecrireFile((await lireFile()).filter((o) => o.uuid !== id)))

function ajouterConflit(op, message) {
  etat.conflits = [
    { id: op.uuid, numero: op.numero, action: op.action, message, date: new Date().toISOString() },
    ...etat.conflits,
  ].slice(0, 20)
  ecrire('bs_conflits', etat.conflits)
}

export function effacerConflits() {
  etat.conflits = []
  ecrire('bs_conflits', [])
}

async function envoyer(op) {
  const base = `/livraisons/${op.livraisonId}`

  if (op.action === 'preuve') {
    const formulaire = new FormData()
    formulaire.append('photo', op.photo, 'preuve.jpg')

    return api.envoyerFichier(`${base}/preuve`, formulaire)
  }

  return api.post(`${base}/${op.action}`, op.payload ?? {}, op.uuid)
}

export async function synchroniser() {
  if (etat.synchroEnCours || !getToken() || !etat.utilisateur) return

  etat.synchroEnCours = true
  let aEnvoye = false

  try {
    // eslint-disable-next-line no-constant-condition
    while (true) {
      const file = await avecVerrou(lireFile)
      const op = file[0]

      if (!op) break

      // Action d'un autre compte (changement d'utilisateur sur le même téléphone) : on l'ignore
      if (op.userId !== etat.utilisateur.id) {
        await retirer(op.uuid)
        continue
      }

      try {
        const rep = await envoyer(op)
        aEnvoye = true
        await retirer(op.uuid)
        etat.enLigne = true

        const reste = (await avecVerrou(lireFile)).some((o) => o.livraisonId === op.livraisonId)

        if (rep?.data && !reste) {
          const i = etat.livraisons.findIndex((l) => l.id === rep.data.id)
          if (i >= 0) etat.livraisons[i] = rep.data
          else etat.livraisons.push(rep.data)
          sauverLivraisons()
        }
      } catch (e) {
        if (e instanceof ReseauError) { etat.enLigne = false; break }
        if (e instanceof ApiError && (e.status === 401 || e.status >= 500)) break

        // Refus définitif du serveur (ex. la livraison a changé entre-temps) : on prévient le livreur
        if (op.action !== 'preuve') ajouterConflit(op, e.message)
        await retirer(op.uuid)
        aEnvoye = true
      }
    }
  } finally {
    etat.synchroEnCours = false
  }

  if (aEnvoye && navigator.onLine) await rafraichir()
}

// ---------- Actions du livreur (appliquées tout de suite, envoyées dès que possible) ----------

function appliquerLocalement(l, action, payload) {
  const termine = (statut) => {
    l.statut = statut
    l.peut_demarrer = false
    l.peut_terminer = false
    l.peut_reporter = false
  }

  if (action === 'demarrer') {
    l.statut = 'en_cours'
    l.demarree_le = new Date().toISOString()
    l.peut_demarrer = false
    l.peut_terminer = true
    l.peut_reporter = true
  }

  if (action === 'terminer' || action === 'echec') {
    for (const x of l.lignes) {
      const saisie = payload.lignes?.find((p) => p.id === x.id)
      x.qte_livree = action === 'echec' ? 0 : (saisie?.qte_livree ?? 0)
      x.motif_ecart = action === 'echec' ? payload.motif : (saisie?.motif_ecart || null)
    }

    const prevu = l.lignes.reduce((s, x) => s + x.qte_prevue, 0)
    const livre = l.lignes.reduce((s, x) => s + x.qte_livree, 0)

    termine(livre === 0 ? 'echouee' : livre >= prevu ? 'livree' : 'partiellement_livree')
    l.terminee_le = new Date().toISOString()
    l.date_effective = l.terminee_le.slice(0, 10)
    l.receptionnaire = payload.receptionnaire ?? l.receptionnaire
    l.retour_en_attente = l.statut !== 'livree'
    if (action === 'echec') l.observation = payload.observation || payload.motif
  }

  if (action === 'reporter') {
    termine('reportee')
    l.terminee_le = new Date().toISOString()
    l.observation = `Reportée : ${payload.motif}`
  }

  l.statut_label = LIBELLES[l.statut]
}

export async function executer(livraison, action, payload = {}, photo = null) {
  const l = livraisonParId(livraison.id)
  const base = { livraisonId: l.id, numero: l.numero, userId: etat.utilisateur.id, creeLe: Date.now() }

  appliquerLocalement(l, action, payload)
  sauverLivraisons()

  await enfiler({ ...base, uuid: uuid(), action, payload })
  if (photo) await enfiler({ ...base, uuid: uuid(), action: 'preuve', photo })

  synchroniser() // sans attendre : fonctionne en ligne comme hors ligne
}

export async function ajouterPreuve(livraison, photo) {
  await enfiler({
    livraisonId: livraison.id,
    numero: livraison.numero,
    userId: etat.utilisateur.id,
    creeLe: Date.now(),
    uuid: uuid(),
    action: 'preuve',
    photo,
  })

  synchroniser()
}

// ---------- Surveillance du réseau ----------

export function demarrerSurveillance() {
  chargerFile()

  const reprise = () => {
    etat.enLigne = navigator.onLine
    if (navigator.onLine) synchroniser().then(rafraichir)
  }

  window.addEventListener('online', reprise)
  window.addEventListener('offline', () => (etat.enLigne = false))
  document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && reprise())

  setInterval(() => {
    if (document.visibilityState !== 'visible' || !getToken()) return
    synchroniser().then(rafraichir)
  }, 30000)

  reprise()
}