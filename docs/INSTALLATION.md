# Installation et développement local

Les commandes ci-dessous sont à lancer depuis la racine du dépôt, sauf indication contraire.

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
`APP_ENV=production` et `APP_DEBUG=false`. L'authentification Bearer est disponible ; le routage des nouvelles pages React
sera complété avec les fonctionnalités correspondantes.

## Activer un compte administrateur

Après `php artisan migrate`, tous les comptes existants ont le rôle `user`.
Aucun compte ne devient administrateur automatiquement.

1. Créer un compte via React et vérifier son adresse email.
2. Depuis `backend/`, promouvoir ce compte actif et vérifié :

```bash
php artisan admin:promote adresse@example.test
```

3. Se reconnecter dans React, puis ouvrir **Administration**.

L'écran permet de consulter les statistiques comptes/documents, désactiver ou
réactiver les utilisateurs, supprimer un compte avec ses fichiers, et consulter,
télécharger ou supprimer les documents globaux. Les comptes administrateurs sont
protégés des actions de désactivation/suppression de l'interface.

La commande et les actions sensibles sont journalisées. Les rôles ne sont pas
modifiables depuis l'inscription, le profil ou le formulaire d'état du compte.
