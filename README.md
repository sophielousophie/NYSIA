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
├── docs/           # Documentation du projet
├── compose.yaml    # MariaDB locale
└── README.md
```

## Stack technique

![React 19](https://img.shields.io/badge/React_19-20232A?style=for-the-badge&logo=react&logoColor=61DAFB)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS_4-0F172A?style=for-the-badge&logo=tailwindcss&logoColor=38BDF8)
![Vite 8](https://img.shields.io/badge/Vite_8-646CFF?style=for-the-badge&logo=vite&logoColor=white)

![PHP 8.5](https://img.shields.io/badge/PHP_8.5-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel_13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![MariaDB 11.8](https://img.shields.io/badge/MariaDB_11.8-003545?style=for-the-badge&logo=mariadb&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white)

## Documentation

Les documents suivants distinguent les fonctionnalités implémentées et le travail
restant, avec les dépendances et critères de fin.

- [Checklist complète frontend et backend hors RAG](docs/FEATURES_HORS_RAG.md).
- [Installation, configuration et démarrage local](docs/INSTALLATION.md).
- [Backend : comptes, documents et premier RAG](docs/BACKEND_FEATURES.md).
- [Frontend : écrans et intégration React](docs/FRONTEND_FEATURES.md).
- [Contrat API partagé : routes, JSON et erreurs](docs/API_CONTRACT.md).

Le parcours minimal React est branché aux API comptes/documents. Le token reste
en mémoire : recharger la page demande une nouvelle connexion.
Les liens d'email sont lisibles dans `backend/storage/logs/laravel.log` en local
(`MAIL_MAILER=log`). Les documents restent `pending` tant que B05 n'est pas développé.

`composer run dev` lance `api:serve` avec les limites d'upload de 10 Mio par fichier
et 12 Mio par requête. Configurer les mêmes limites sur Apache/PHP au déploiement.
