# ProjetWEB

Membres : 
- Sophie Lou
- Noé Françillard
- Yoann Mallet

VPS :
- production : https://yoann.mallet.13h37.io/
- development : https://sophie.lou.13h37.io/

## Structure

```text
ProjetWEB/
├── frontend/       # React, JavaScript, Tailwind CSS et Vite
├── backend/        # Laravel : API JSON, logique métier et MariaDB
├── compose.yaml    # MariaDB locale
└── CONTEXT.md      # Sujet du projet
```

Le frontend utilise React 19 et Tailwind CSS 4. Le backend utilise Laravel 13.
Les deux applications ont leurs propres dépendances et leur propre `.env`.
React propose une interface minimale : inscription, connexion, vérification email,
page « Bonjour », dépôt et téléchargement des documents. Le backend expose
l'authentification Bearer, la vérification email, le profil, la récupération de
mot de passe et les documents privés (CRUD, upload et téléchargement).
L'extraction et le RAG restent à développer.

## Premières fonctionnalités à développer

Les documents suivants distinguent les fonctionnalités implémentées et le travail
restant, avec les dépendances et critères de fin.

- [Backend : comptes, documents et premier RAG](backend/FEATURES.md).
- [Frontend : écrans et intégration React](frontend/FEATURES.md).
- [Contrat API partagé : routes, JSON et erreurs](API_CONTRACT.md).

Le parcours minimal React est branché aux API comptes/documents. Le token reste
en mémoire : recharger la page demande une nouvelle connexion.
Les liens d'email sont lisibles dans `backend/storage/logs/laravel.log` en local
(`MAIL_MAILER=log`). Les documents restent `pending` tant que B05 n'est pas développé.

`composer run dev` lance `api:serve` avec les limites d'upload de 10 Mio par fichier
et 12 Mio par requête. Configurer les mêmes limites sur Apache/PHP au déploiement.

## Prérequis

- PHP 8.5 pour les dépendances actuellement verrouillées, avec PDO MySQL,
  mbstring, XML, cURL, fileinfo et ZIP.
- Composer 2.
- Node.js 22.12+ ou une version LTS plus récente compatible avec Vite, et npm.
- Docker et le plugin Docker Compose pour la base locale.

## Installation après clonage

Depuis la racine du dépôt :

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
cd ..
```

Choisir un mot de passe dans `DB_PASSWORD` du fichier `backend/.env`.
Pour en générer un :

```bash
php -r 'echo bin2hex(random_bytes(24)), PHP_EOL;'
```

Puis, depuis la racine :

```bash
docker compose --env-file backend/.env up -d --wait
cd backend
php artisan migrate
cd ../frontend
cp .env.example .env
npm ci
npm run build
```

## Lancer le développement

Depuis la racine, démarrer la base :

```bash
docker compose --env-file backend/.env up -d --wait
```

Dans un premier terminal :

```bash
cd backend
composer run dev
```

Dans un second terminal :

```bash
cd frontend
npm run dev
```

- Interface React : [http://localhost:5173](http://localhost:5173).
- API Laravel : [http://localhost:8000/api/v1/health](http://localhost:8000/api/v1/health).
- La racine du backend ne sert pas de page HTML et renvoie une erreur JSON 404.

## Configuration

| Fichier | Contenu |
| --- | --- |
| `backend/.env` | Clé Laravel, accès MariaDB, configuration serveur |
| `frontend/.env` | `VITE_API_URL=http://localhost:8000/api/v1` |
| `backend/.env.example` | Modèle partageable pour Laravel |
| `frontend/.env.example` | Modèle partageable pour React |

Dans le backend :

- MariaDB écoute seulement sur `127.0.0.1:3307` ; le conteneur utilise `3306`.

## Vérifications

Depuis `backend/` :

```bash
php artisan test
```

Les tests utilisent SQLite en mémoire, indépendamment de MariaDB locale.

Depuis `frontend/` :

```bash
npm run lint
npm run build
```

## Déploiement futur

Sur les VPS Debian/Apache, servir `frontend/dist/` après `npm run build`, et
pointer le site de l'API vers `backend/public/`. Prévoir HTTPS et les adresses
publiques dans `VITE_API_URL`, `APP_URL` et `FRONTEND_URL`. Pour Laravel, utiliser
`APP_ENV=production` et `APP_DEBUG=false`. Le routage React et l'authentification
Bearer seront ajoutés avec les fonctionnalités correspondantes.
