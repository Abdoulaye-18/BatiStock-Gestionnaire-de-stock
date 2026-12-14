# 🏗️ BatiStock

Application de gestion des stocks de matériaux de construction : stocks multi-dépôts, commandes clients, demandes de chantier et livraisons, avec une application mobile (PWA) pour le livreur.

> Projet académique, Génie Informatique, Groupe SupDeCo Dakar.

## 📌 Sommaire

- [Contexte](#-contexte)
- [Fonctionnalités](#-fonctionnalités)
- [Rôles](#-rôles)
- [Architecture](#-architecture)
- [Installation](#-installation)
- [Application livreur](#-application-livreur-pwa)
- [Recommandations de réapprovisionnement](#-recommandations-de-réapprovisionnement)
- [Règles de gestion](#-règles-de-gestion)
- [Tests](#-tests)
- [Limites](#-limites)
- [Auteur](#-auteur)

## 🎯 Contexte

Le suivi manuel des matériaux (ciment, fer, sable, briques) provoque des erreurs de stock, des pertes d'information et des retards de livraison. BatiStock centralise ces opérations et garde une trace de chaque mouvement.

## ✨ Fonctionnalités

- **Catalogue :** articles, catégories, dépôts, fournisseurs.
- **Stocks :** suivi par article et par dépôt, entrées, sorties, transferts, ajustements.
- **Ventes :** clients et commandes.
- **Chantiers :** demandes d'approvisionnement avec approbation et notification.
- **Livraisons :** complètes, partielles, échouées ou reportées.
- **Pilotage :** tableau de bord, rapports avec export CSV, journal d'activité.
- **Administration :** gestion des utilisateurs et des rôles.
- **Aide à la décision :** recommandations avant rupture de stock.

## 👥 Rôles

| Rôle | Responsabilité principale |
|---|---|
| Administrateur | Utilisateurs et journal d'activité |
| Gestionnaire | Stocks, préparation, chargement des livraisons |
| Responsable de chantier | Demandes de matériaux |
| Responsable de contrôle | Approbation des demandes et rapports |
| Livreur | Suivi de ses livraisons sur mobile |

## 🧱 Architecture

```
Navigateur (Vue 3 + Inertia) ──┐
                               ├──> Laravel ──> MySQL
PWA livreur (Vue 3) ── API ────┘
```

| Couche | Technologie |
|---|---|
| Backend | Laravel |
| Frontend web | Vue 3, Inertia.js, Tailwind CSS |
| Mobile | PWA Vue 3 + Tailwind (`livreur-app/`) |
| Base de données | MySQL |
| Environnement local | Laragon |

Organisation du backend : contrôleurs minces, règles métier dans des **services**, validation par des **Form Requests**, accès protégés par rôle.

## 🚀 Installation

### Prérequis

PHP, Composer, Node.js et npm, MySQL (ou Laragon), Git.

### Étapes

```bash
git clone <URL_DU_DEPOT>
cd <NOM_DU_DOSSIER>

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Créer une base MySQL, puis configurer `.env` :

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=batistock
DB_USERNAME=root
DB_PASSWORD=
```

Créer les tables et lancer l'application, dans deux terminaux :

```bash
php artisan migrate
php artisan serve
```

```bash
npm run dev
```

L'application est disponible sur `http://127.0.0.1:8000`.

> Une base neuve est vide : créez un premier compte administrateur avant de vous connecter.

## 📱 Application livreur (PWA)

```bash
cd livreur-app
npm install
npm run dev
```

L'adresse de l'API doit pointer vers le serveur Laravel.

- La sortie de stock a lieu **au chargement**, validé par le gestionnaire.
- Le livreur déclare le résultat et **ne modifie jamais le stock**.
- L'installation sur téléphone nécessite le **HTTPS**.

## 🤖 Recommandations de réapprovisionnement

Le moteur de calcul estime la date de rupture de chaque matériau :

- **Consommation journalière :** moyenne pondérée des sorties sur 14 jours (50 %), 30 jours (30 %) et 90 jours (20 %).
- **Couverture :** stock disponible ÷ consommation journalière.
- **Point de commande :** consommation × délai fournisseur + stock de sécurité.

Une IA (Claude, d'Anthropic) peut rédiger un avis à partir de ces chiffres. Elle est facultative : sans clé, un texte automatique s'affiche.

```env
ANTHROPIC_API_KEY=
ANTHROPIC_MODEL=claude-sonnet-5-5
```

⚠️ Ne publiez jamais votre clé API.

**Données de démonstration (facultatif, sur une copie de la base uniquement) :**

```bash
php artisan db:seed --class=DonneesDemoConsommationSeeder
```

## 📏 Règles de gestion

1. Chaque article a une référence unique.
2. Le stock ne peut jamais être négatif.
3. Chaque mouvement est lié à un utilisateur, une date et un motif.
4. Une commande ou une demande ne diminue pas le stock avant la sortie effective.
5. Une demande de chantier doit être approuvée avant la sortie.
6. Une livraison partielle n'enregistre que les quantités réellement livrées.
7. Les opérations validées ne sont pas supprimées : les corrections sont tracées.

## 🧪 Tests

```bash
php artisan test
```

Scénarios manuels prioritaires :

- Livraison complète, partielle, échouée et reportée.
- Refus d'une sortie supérieure au stock.
- Un livreur ne peut pas voir les livraisons d'un autre.

## ⚠️ Limites

- Pas de géolocalisation GPS en temps réel.
- Pas d'optimisation des itinéraires.
- La prévision dépend de la qualité de l'historique des sorties.

## 👤 Auteur

**Abdoulaye-DIALLO**, étudiant en Génie Informatique, Groupe SupDeCo Dakar.