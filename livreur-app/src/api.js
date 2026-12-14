// Communication avec l'API Laravel (/api/livreur/...)
const BASE = '/api/livreur'
const CLE_JETON = 'bs_token'

export class ReseauError extends Error {}

export class ApiError extends Error {
  constructor(message, status, errors = null) {
    super(message)
    this.status = status
    this.errors = errors
  }
}

export const getToken = () => localStorage.getItem(CLE_JETON)
export const setToken = (t) => (t ? localStorage.setItem(CLE_JETON, t) : localStorage.removeItem(CLE_JETON))

let surSessionExpiree = () => {}
export const onSessionExpiree = (fn) => (surSessionExpiree = fn)

async function requete(methode, chemin, { corps, formData, operationId, authentifie = true } = {}) {
  const entetes = { Accept: 'application/json' }
  const jeton = getToken()

  if (authentifie && jeton) entetes.Authorization = `Bearer ${jeton}`
  if (operationId) entetes['X-Operation-Id'] = operationId
  if (corps !== undefined) entetes['Content-Type'] = 'application/json'

  const controle = new AbortController()
  const minuteur = setTimeout(() => controle.abort(), 20000)

  let reponse
  try {
    reponse = await fetch(BASE + chemin, {
      method: methode,
      headers: entetes,
      body: formData ?? (corps !== undefined ? JSON.stringify(corps) : undefined),
      signal: controle.signal,
    })
  } catch {
    throw new ReseauError('Pas de connexion au serveur.')
  } finally {
    clearTimeout(minuteur)
  }

  let donnees = null
  try { donnees = await reponse.json() } catch { /* réponse sans corps */ }

  if (reponse.status === 401 && authentifie) {
    setToken(null)
    surSessionExpiree()
    throw new ApiError('Session expirée, reconnectez-vous.', 401)
  }

  if (!reponse.ok) {
    const premiere = donnees?.errors ? Object.values(donnees.errors)[0]?.[0] : null
    throw new ApiError(premiere || donnees?.message || `Erreur ${reponse.status}`, reponse.status, donnees?.errors ?? null)
  }

  return donnees
}

export const api = {
  get: (chemin) => requete('GET', chemin),
  post: (chemin, corps = {}, operationId = null, options = {}) => requete('POST', chemin, { corps, operationId, ...options }),
  patch: (chemin, corps = {}) => requete('PATCH', chemin, { corps }),
  envoyerFichier: (chemin, formData, operationId = null) => requete('POST', chemin, { formData, operationId }),
}