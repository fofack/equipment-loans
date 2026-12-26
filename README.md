# Equipment Loans

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)
![TypeScript](https://img.shields.io/badge/TypeScript-6-3178C6?logo=typescript&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

Application web de gestion de prêts d'équipement : une API Laravel, une interface Vue 3 en TypeScript et une base PostgreSQL, le tout conteneurisé pour le développement et la production.

> **État du projet : en cours de développement.** Le socle technique est en place et fonctionnel. Les fonctionnalités métier sont décrites dans la [feuille de route](#feuille-de-route).

## Sommaire

- [Architecture](#architecture)
- [Choix techniques](#choix-techniques)
- [Démarrage rapide](#démarrage-rapide)
- [Développement](#développement)
- [API](#api)
- [Tests et qualité](#tests-et-qualité)
- [Production](#production)
- [Feuille de route](#feuille-de-route)

## Architecture

```mermaid
flowchart LR
    U[Navigateur] --> N[Nginx<br/>interface Vue 3]
    N -->|/api| B[Laravel 13<br/>PHP 8.5]
    B --> P[(PostgreSQL 17)]
```

Nginx sert l'interface et transmet les requêtes `/api` au backend. Le navigateur ne voit donc qu'une seule origine, ce qui évite toute configuration CORS.

| | Développement | Production |
|---|---|---|
| Serveur PHP | `artisan serve` | PHP-FPM |
| Code backend | Monté depuis la machine hôte | Copié dans l'image |
| Dépendances PHP | Toutes | Sans les paquets de développement |
| Ports exposés | Frontend, backend, PostgreSQL, Mailpit | Frontend uniquement |
| Secrets | Valeurs locales par défaut | Obligatoires : le démarrage échoue s'ils manquent |

```text
.
├── src/
│   ├── backend/          API Laravel
│   └── frontend/         Interface Vue 3 + TypeScript
├── deployment/docker/    Fichiers Compose et configuration Nginx de production
└── run.sh                Lancement des environnements
```

## Choix techniques

- **Un seul Dockerfile backend, en plusieurs étapes.** Les cibles `dev` et `prod` partagent la même base : même version de PHP et mêmes extensions partout.
- **Conteneur backend sans privilèges.** PHP s'exécute avec un utilisateur dédié, pas en `root`.
- **Aucun secret dans les images.** Les fichiers `.env` sont exclus du contexte de build et fournis à l'exécution.
- **Démarrage ordonné.** Le backend attend que PostgreSQL soit prêt, puis applique les migrations.
- **Proxy résistant aux redéploiements.** Nginx résout l'adresse du backend à chaque requête : recréer ce conteneur n'oblige pas à redémarrer le frontend.
- **Tests isolés.** PHPUnit utilise SQLite en mémoire, même lancé dans le conteneur, et ne touche jamais à la base de développement.

## Démarrage rapide

Prérequis : Docker avec Compose v2 et Bash (Git Bash ou WSL sous Windows).

```bash
git clone https://github.com/fofack/equipment-loans.git
cd equipment-loans

cp src/backend/.env.example src/backend/.env
./run.sh dev --build

# Première installation uniquement : génère la clé de l'application
docker exec equipment-loans-backend-1 php artisan key:generate
docker restart equipment-loans-backend-1
```

| Service | Adresse |
|---|---|
| Interface | http://localhost:8081 |
| API (vérification d'état) | http://localhost:8081/api/health |
| Documentation de l'API (OpenAPI) | http://localhost:8081/api/documentation |
| Courriels envoyés (Mailpit) | http://localhost:8025 |
| Backend en direct | http://localhost:8001 |
| PostgreSQL | `localhost:5432` |

Un compte manager est créé au premier démarrage à partir des variables `MANAGER_*` de `src/backend/.env`.

Les ports se changent avec les variables `FRONTEND_PORT`, `BACKEND_PORT`, `POSTGRES_PORT` et `MAILPIT_PORT`.

## Développement

**Backend :** les modifications du code sont prises en compte immédiatement. Les commandes Artisan se lancent dans le conteneur :

```bash
docker exec equipment-loans-backend-1 php artisan migrate:status
```

**Frontend :** pour le rechargement à chaud, lancez Vite sur la machine hôte (Node.js 24.12 ou plus récent). L'interface est alors sur http://localhost:3000 et `/api` est redirigé vers le backend.

```bash
cd src/frontend
npm ci
npm run dev
```

**Arrêter l'environnement :**

```bash
docker compose -p equipment-loans -f deployment/docker/compose.dev.yml down
```

## API

L'API est documentée au format OpenAPI avec Scramble, qui la déduit du code. Le document brut est servi sur `/api/docs.json`. L'authentification utilise des jetons Laravel Sanctum, à envoyer dans l'en-tête `Authorization: Bearer <jeton>`.

| Méthode | Route | Rôle |
|---|---|---|
| `POST` | `/api/auth/login` | Se connecter et obtenir un jeton |
| `GET` | `/api/auth/me` | Afficher l'utilisateur connecté |
| `PUT` | `/api/auth/password` | Changer son mot de passe |
| `POST` | `/api/auth/logout` | Révoquer le jeton utilisé |
| `POST` | `/api/auth/activate` | Activer un compte invité en choisissant son mot de passe |
| `GET` | `/api/members` | Lister les membres |
| `POST` | `/api/members` | Inviter un membre |
| `POST` | `/api/members/{id}/invitation` | Renvoyer le lien d'activation |
| `POST` | `/api/members/{id}/deactivate` | Désactiver un membre |

Il n'y a pas d'inscription libre. Le responsable invite un membre, qui reçoit par courriel un lien valable 7 jours et utilisable une seule fois. Un compte ne peut être désactivé que si tout le matériel a été rendu ; l'historique des prêts est conservé. Les routes `/api/members` sont réservées au responsable.

En cas d'erreur, l'API ne renvoie que le code HTTP, sans message. Une erreur 422 précise en plus les champs refusés, par exemple `{"errors": {"email": ["validation.required"]}}`.

La documentation n'est accessible qu'en environnement local.

Pour l'exporter dans un fichier `api.json` :

```bash
docker exec equipment-loans-backend-1 php artisan scramble:export
```

## Tests et qualité

| Vérification | Commande | Répertoire |
|---|---|---|
| Tests backend (PHPUnit) | `docker exec equipment-loans-backend-1 php artisan test` | racine |
| Style PHP (Pint) | `docker exec equipment-loans-backend-1 ./vendor/bin/pint --test` | racine |
| Tests unitaires frontend (Vitest) | `npm run test:unit -- --run` | `src/frontend` |
| Typage (vue-tsc) | `npm run type-check` | `src/frontend` |
| Lint, avec correction automatique (Oxlint, ESLint) | `npm run lint` | `src/frontend` |

## Production

```bash
cp deployment/docker/.env.prod.example deployment/docker/.env.prod
# Renseigner APP_KEY, POSTGRES_PASSWORD, MANAGER_EMAIL, MANAGER_PASSWORD,
# MAIL_HOST et MAIL_FROM_ADDRESS dans .env.prod
./run.sh prod --build
```

Seul le frontend est exposé, sur le port 8081 par défaut. Le HTTPS doit être assuré par un reverse proxy placé devant.

## Feuille de route

- [x] Environnements Docker de développement et de production
- [x] Communication entre l'interface, l'API et la base de données
- [x] Connexion, déconnexion et changement de mot de passe
- [x] Invitation, activation et désactivation des membres (API)
- [ ] Écrans de connexion, d'activation et de gestion des membres
- [ ] Catalogue des équipements et suivi des disponibilités
- [ ] Demandes de prêt, validation et retours
- [ ] Suivi des retards et notifications
- [ ] Intégration continue avec GitHub Actions

## Auteur

Conçu et développé par [@fofack](https://github.com/fofack).
