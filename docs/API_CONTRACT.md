# Contrat API des premiers lots

État au 17 décembre 2026 : les routes de santé, de compte et de gestion documentaire
ci-dessous sont implémentées. Les routes de conversations/RAG restent un contrat
prévisionnel. React peut maintenant intégrer les comptes et documents réels.

Les documents déposés restent `pending` : aucun worker d'extraction ou d'indexation
n'est encore implémenté. Le téléchargement et le CRUD fonctionnent indépendamment.
Le frontend propose maintenant le parcours minimal inscription/connexion,
vérification email et dépôt/téléchargement. Le profil éditable et les écrans
de récupération restent à construire.

## Conventions partagées

- Base locale : `http://localhost:8000/api/v1`.
- JSON avec `Accept: application/json`. `Content-Type: application/json` pour les
  corps JSON ; FormData pour les fichiers, sans fixer manuellement le Content-Type.
- Routes privées : `Authorization: Bearer <token>`.
- Dates ISO 8601 avec fuseau ; champs JSON en snake_case ; identifiants numériques.
- Objet retourné dans `data`, liste paginée dans `data` avec `meta` et `links`.
- Exceptions : health garde son format existant, erreurs et réponses 204 sans enveloppe.
- Aucune route ne retourne mot de passe, hash de token, vecteur ou chemin de stockage.
- La date de vérification email, `is_active` et `role` sont gérés par le serveur,
  jamais modifiables depuis une mise à jour de profil.
- Toutes les routes privées sauf celles du compte exigent un email vérifié.
- CORS autorise `FRONTEND_URL`. Le premier lot utilise un Bearer explicite,
  sans session web par cookie ; ne pas activer `credentials: include` par défaut.

## Compte et authentification

| Méthode | Route relative | Accès | Corps | Succès |
| --- | --- | --- | --- | --- |
| GET | `/health` | Public | — | 200, format existant |
| POST | `/auth/register` | Public | name, email, password, password_confirmation | 201, utilisateur non vérifié |
| POST | `/auth/login` | Public | email, password | 200, token et utilisateur |
| POST | `/auth/logout` | Bearer, compte actif | — | 204, révocation du token courant |
| GET | `/me` | Bearer, compte actif | — | 200, utilisateur |
| PATCH | `/me` | Bearer, compte actif | name | 200, utilisateur mis à jour |
| PUT | `/me/password` | Bearer, compte actif | current_password, password, password_confirmation | 204, tokens révoqués |
| POST | `/auth/email/resend` | Bearer, compte actif | — | 202, confirmation générique |
| POST | `/auth/email/verify` | Token de vérification | email, token | 204, email validé |
| POST | `/auth/forgot-password` | Public | email | 202, confirmation générique |
| POST | `/auth/reset-password` | Token de réinitialisation | email, token, password, password_confirmation | 204, tokens de connexion révoqués |

Validation implémentée : nom requis (100 caractères max), email valide
(255 max, unicité insensible à la casse), mot de passe de 12 caractères minimum
et confirmé, avec une limite de 72 octets imposée par bcrypt. Les emails sont
normalisés en minuscules à l'inscription et à la connexion. React doit refléter
ces limites et afficher les erreurs serveur.

Utilisateur (inscription et `/me` : `{ "data": <utilisateur> }`) :

```json
{
  "id": 1,
  "name": "Camille",
  "email": "camille@example.test",
  "email_verified_at": null,
  "is_active": true,
  "role": "user"
}
```

Connexion :

```json
{
  "data": {
    "token": "<token retourné une seule fois>",
    "token_type": "Bearer",
    "expires_at": "2026-12-17T19:00:00+01:00",
    "user": {
      "id": 1,
      "name": "Camille",
      "email": "camille@example.test",
      "email_verified_at": null,
      "is_active": true,
      "role": "user"
    }
  }
}
```

Durée initiale : 8 heures, sans refresh automatique. Token conservé en
mémoire par React ; rechargement complet → reconnexion. La déconnexion ne révoque
que le token courant ; changement/réinitialisation de mot de passe révoquent tous les tokens.

Pour le premier lot, email de profil non modifiable. Un compte non vérifié peut
se connecter et utiliser les routes du compte, mais reçoit 403 `email_not_verified`
sur les documents et conversations. Un compte inactif est refusé avec 403 `account_disabled`.

Vérification et récupération : tokens distincts, aléatoires, stockés hashés,
à usage unique et valides 60 minutes. La vérification utilise `AUTH_VERIFICATION_EXPIRE`,
les tokens de connexion `AUTH_TOKEN_EXPIRE` (minutes). La durée des liens de
réinitialisation se configure dans `config/auth.php` (`passwords.users.expire`). Liens frontend :
`/verifier-email?email=...&token=...` et
`/reinitialiser-mot-de-passe?email=...&token=...` avec paramètres encodés.
Le formulaire transmet ces valeurs au backend. Un renvoi invalide l'ancien token.
Un token invalide, expiré ou réutilisé retourne 422 avec un message compréhensible.
Ne pas placer de token Bearer de connexion dans ces liens.

## Documents

| Méthode | Route relative | Corps | Succès |
| --- | --- | --- | --- |
| GET | `/documents?page=1` | — | 200, liste privée paginée |
| POST | `/documents` | multipart : file, title, description facultative | 201, document `pending` |
| GET | `/documents/{id}` | — | 200, document avec statut courant |
| PATCH | `/documents/{id}` | title, description | 200, métadonnées mises à jour |
| GET | `/documents/{id}/download` | — | 200, fichier en pièce jointe |
| DELETE | `/documents/{id}` | — | 204 |

Tous ces accès exigent Bearer + compte actif + email vérifié. Chaque requête
filtre les données du propriétaire. Document absent ou appartenant à un autre compte : 404.
Le remplacement du fichier n'est pas prévu dans ce premier lot.

Validation implémentée : titre non vide de 255 caractères max, description nullable
(2 000 caractères max), fichier TXT UTF-8, PDF ou DOCX de 10 Mio max. Le dépôt vérifie l'extension et
le contenu de base (MIME/signature PDF/conteneur DOCX), mais pas encore l'extraction.
Un PDF scanné peut donc être déposé ; l'absence de texte sera détectée dans B05.
`composer run dev` utilise `api:serve` avec une limite fichier de 10 Mio et une
limite requête de 12 Mio. Sur Apache/PHP de production, configurer ces limites
séparément. CORS expose `Content-Disposition` pour récupérer le nom au téléchargement.
Un format refusé retourne 422 ; une limite d'infrastructure peut produire 413.
Un fichier accepté mais non extractible passe ensuite à `failed`.

```json
{
  "data": {
    "id": 42,
    "title": "Procédure de remboursement",
    "description": "Guide interne",
    "original_name": "remboursement.pdf",
    "mime_type": "application/pdf",
    "size_bytes": 182400,
    "status": "pending",
    "error_message": null,
    "created_at": "2026-12-17T14:30:00+01:00"
  }
}
```

`status` : `pending` → `processing` → `ready` ou `failed`.
`error_message` est nullable et contient uniquement une explication publique.
La consultation et le téléchargement restent possibles lors d'un échec d'indexation.
Actuellement, aucun traitement n'est déclenché : afficher « En attente d'indexation »
sans polling permanent. Lorsque B05 sera connecté, interroger le détail toutes
les 3 secondes pendant le traitement, avec arrêt au démontage ou à la fin.

Pagination initiale : 20 éléments par page, tri par date d'ajout décroissante
puis ID décroissant. Format commun aux listes :

```json
{
  "data": [],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 0 },
  "links": { "first": "<url>", "last": "<url>", "prev": null, "next": null }
}
```

## Administration — implémentée le 18 décembre 2026

Toutes ces routes exigent un Bearer valide, un compte actif, un email vérifié
et `role=admin`. Les comptes ordinaires reçoivent 403 `forbidden`.
`role` vaut `user` par défaut, est retourné par `/me` et la connexion, et ne peut
être défini ni à l'inscription ni dans le profil.

| Méthode | Route relative | Corps / résultat |
| --- | --- | --- |
| GET | `/admin/stats` | 200, compteurs globaux dans `data` |
| GET | `/admin/users?page=1` | 200, comptes paginés (20 par page, ID décroissant) |
| GET | `/admin/users/{id}` | 200, détail du compte |
| PATCH | `/admin/users/{id}` | `is_active` booléen uniquement ; 200, compte actualisé |
| DELETE | `/admin/users/{id}` | 204, compte et documents supprimés |
| GET | `/admin/documents?page=1` | 200, documents globaux paginés (20 par page, ID décroissant) |
| GET | `/admin/documents/{id}` | 200, détail du document |
| GET | `/admin/documents/{id}/download` | 200, pièce jointe protégée |
| DELETE | `/admin/documents/{id}` | 204, fichier et métadonnées supprimés |

Un compte administratif reprend les champs de l'utilisateur et ajoute
`created_at` et `documents_count`. Un document administratif reprend les champs
du document et ajoute `owner: {id, name, email}`. Aucun chemin privé ou hash n'est exposé.

Les statistiques comprennent `users_total`, `users_active`, `users_inactive`,
`users_verified`, `administrators_total`, `documents_total` et `storage_bytes`.
Le total des comptes inclut les administrateurs. Les statistiques IA, achats et
coûts seront ajoutées lors du développement de ces modules.

Une désactivation révoque tous les tokens, sessions et liens de récupération
existants. La réactivation est possible, mais nécessite une nouvelle connexion ;
les anciens tokens ne sont pas restaurés. Les administrateurs, y compris le
compte connecté, ne peuvent pas être désactivés ou supprimés par cette API (403).
Il n'existe pas d'endpoint public de promotion ou de modification de rôle.

La suppression d'un compte retire ses fichiers, documents, tokens, sessions et
liens de récupération. Les fichiers sont placés en quarantaine pendant la
transaction et restaurés si celle-ci échoue. Le journal d'audit conserve les
identifiants de l'acteur et de la cible via `user_id` et `target_user_id` ; les
anciens événements dont l'acteur est supprimé conservent leurs données avec un
`user_id` nul. La purge des données RAG et le traitement des futures factures
seront à intégrer à la création de ces modules.

Les routes personnelles `/documents` restent strictement limitées au propriétaire,
même pour un administrateur. Les accès globaux passent par `/admin/documents`.
React affiche les confirmations avant suppression de compte/document et avant
changement d'état d'un compte.

Pour créer un administrateur, inscrire puis vérifier un compte existant et,
depuis `backend/`, exécuter sur le serveur :

```bash
php artisan admin:promote adresse@example.test
```

La commande refuse les comptes absents, inactifs ou non vérifiés. Elle ne modifie
pas le mot de passe, révoque les tokens lors de la promotion et journalise l'action.
Se reconnecter ensuite pour afficher le bouton **Administration** dans React.

## Première conversation RAG (après les comptes et documents)

| Méthode | Route relative | Corps | Succès |
| --- | --- | --- | --- |
| POST | `/conversations` | title facultatif | 201, conversation |
| GET | `/conversations?page=1` | — | 200, liste paginée |
| GET | `/conversations/{id}/messages?page=1` | — | 200, messages paginés |
| POST | `/conversations/{id}/messages` | content, request_id | 201, réponse assistant |

Accès réservé au propriétaire actif et vérifié ; ID d'un autre compte → 404.
Conversation : `id`, `title`, `created_at`. Historique trié par ID croissant,
20 éléments par page. Message : `id`, `role` (`user` ou `assistant`), `content`,
`answer_status` et `sources` (null et liste vide pour un message utilisateur).

Question : contenu de 1 à 4 000 caractères, `request_id` UUID créé par React.
Le backend empêche une double génération et un double débit pour un même
request_id du compte ; une répétition terminée renvoie la réponse existante (200),
une répétition en cours retourne 409 `request_in_progress`.
Première version sans streaming, réponse synchrone avec timeout serveur borné.

```json
{
  "data": {
    "id": 12,
    "role": "assistant",
    "content": "Le délai indiqué est de 30 jours [1].",
    "answer_status": "answered",
    "sources": [
      {
        "reference": 1,
        "document_id": 42,
        "document_title": "Procédure de remboursement",
        "chunk_id": 100,
        "page": 2,
        "excerpt": "Le remboursement intervient sous 30 jours."
      }
    ]
  }
}
```

`page` peut être null selon le format. L'extrait est un passage, pas le fichier entier.
`answer_status` vaut `answered` ou `not_found`. Pour `not_found`, `sources` est vide
et le contenu explique l'absence d'information ; ce résultat est un succès HTTP,
pas une panne fournisseur. Proposition : une réponse terminée, même `not_found`,
consomme un crédit ; une erreur technique ne le consomme pas. Le quota initial est
configurable. Sa valeur et la grille de prix seront fixées avant B06.
Les sources historiques doivent rester traçables ; après suppression du document,
son téléchargement renvoie 404 et il est exclu des futures recherches.

## Erreurs et intégration

Erreur de validation (422) :

```json
{
  "message": "Les données transmises sont invalides.",
  "code": "validation_failed",
  "errors": { "email": ["Cette adresse email est déjà utilisée."] }
}
```

Pour les erreurs sans champ, retourner `message` et `code` sans `errors`.
React utilise `code` pour le comportement et `message` pour l'explication.

| HTTP | Code proposé | Traitement frontend |
| --- | --- | --- |
| 401 | unauthenticated | Vider le token et proposer la connexion |
| 403 | email_not_verified / account_disabled | Vérification ou accès refusé |
| 404 | not_found | Ressource indisponible |
| 409 | request_in_progress | Attendre puis consulter l'historique |
| 413 | payload_too_large | Réduire la taille du fichier |
| 422 | validation_failed | Afficher les erreurs des champs |
| 429 | rate_limited | Attendre ; respecter Retry-After si fourni |
| 403 | credits_exhausted | Expliquer que le quota est épuisé |
| 503 | ai_unavailable | Indisponibilité temporaire sans détail fournisseur |
| 504 | ai_timeout | Délai dépassé ; vérifier l'historique avant de réessayer |
| 500 | server_error | Message générique, aucun détail technique |

Les réponses d'un proxy peuvent être non JSON : le client doit conserver un
message de secours. Un quota fournisseur est une indisponibilité IA, distincte
du quota de requêtes utilisateur. Ne pas réessayer automatiquement les opérations
payantes après une perte réseau ; réutiliser le même request_id en cas de reprise contrôlée.

Toute modification de champ, route ou statut doit mettre à jour ce contrat et
être signalée au responsable de l'autre application avant intégration.

## Utilisation du backend actuel

1. Depuis la racine : `docker compose --env-file backend/.env up -d --wait`.
2. Depuis `backend/` : `composer install`, `php artisan migrate`, `composer run dev`.
3. Envoyer un POST JSON à `/api/v1/auth/register`, puis à `/api/v1/auth/login`.
4. Conserver `data.token` côté client et l'envoyer comme Bearer pour `/me`.
5. En local (`MAIL_MAILER=log`), lire le lien reçu dans
   `backend/storage/logs/laravel.log`, puis transmettre email/token à
   `/auth/email/verify`. La page React de vérification permet maintenant de confirmer le lien.
6. Envoyer `file`, `title` et éventuellement `description` en multipart à `/documents`.
7. Consulter `/documents`, modifier via PATCH, télécharger avec Bearer sur
   `/documents/{id}/download` et supprimer via DELETE.

Les liens d'email pointent vers `FRONTEND_URL`. Pour un déploiement, prévoir un
mailer réel. Ne pas partager les journaux locaux : le mailer `log` y écrit les
liens sensibles pour le développement. Les logs d'audit en base ne stockent pas ces tokens.
Les tentatives de connexion, inscription, récupération, renvoi et changement de
mot de passe sont limitées. Les retours 429 conservent `Retry-After`.
