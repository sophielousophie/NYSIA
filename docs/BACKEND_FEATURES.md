# Premières fonctionnalités backend

Pour le périmètre complet du sujet, consulter la [checklist hors RAG](FEATURES_HORS_RAG.md).

Statut au 17 décembre 2026 : B01 à B04 sont implémentés pour les comptes et
le CRUD documentaire privé. Les 51 tests passent ; les migrations ont été
appliquées à MariaDB locale. B05 (extraction/indexation) et B06 (RAG) restent à faire.
Les fichiers déposés sont `pending` et restent consultables/téléchargeables.

Références : [contrat API](API_CONTRACT.md), [travail frontend](FRONTEND_FEATURES.md).
Les choix du contrat sont des propositions de départ pour l'équipe.

## Ordre de réalisation

| Ordre | Lot | Dépendances | Résultat attendu |
| --- | --- | --- | --- |
| 1 | B01 — Conventions API et accès | Socle existant | Réponses JSON cohérentes et authentification Bearer |
| 2 | B02 — Comptes | B01 | Inscription, connexion, email vérifié, déconnexion |
| 3 | B03 — Profil et récupération | B02 | Profil modifiable et récupération du mot de passe |
| 4 | B04 — Documents | B02 | CRUD privé des documents, téléchargement protégé |
| 5 | B05 — Indexation | B04 | TXT puis PDF texte/DOCX prêts pour la recherche |
| 6 | B06 — Première question RAG | B05 | Réponse avec sources ou absence d'information |

Le premier jalon est B01+B02, intégré aux écrans F01 à F03. Ne pas attendre
le RAG pour brancher React sur les vraies routes.

## B01 — Conventions et authentification API

- [x] Définir les routes dans `routes/api.php`, sous le préfixe existant `/api/v1`.
- [x] Mettre en place les tokens Bearer (Sanctum installé, expiration de 8 heures).
- [x] Appliquer les erreurs du contrat : 401, 403, 404, 422 et 429.
- [x] Limiter les tentatives de connexion, renvoi d'email et récupération.
- [x] Refuser les comptes désactivés et les tokens expirés/révoqués.
- [x] Garder CORS limité à l'origine frontend configurée et les secrets côté serveur.

Organisation envisagée : contrôleurs dans `app/Http/Controllers/Api/V1`,
validation dans `app/Http/Requests`, réponses dans `app/Http/Resources`.
Créer les classes avec Artisan au fur et à mesure, après vérification des versions.
L'installation des dépendances relève de l'implémentation, pas de cette documentation.

Terminé lorsque : une route privée refuse une requête sans token ou avec un
token invalide ; une erreur de validation retourne les champs en JSON sans trace technique.

## B02 — Inscription, connexion et vérification email

- [x] Inscription : nom, email unique, mot de passe confirmé ; hashage côté serveur.
- [x] Créer le compte non vérifié, envoyer le lien de vérification.
- [x] Connexion : vérifier les identifiants, émettre un token limité dans le temps.
- [x] Un compte non vérifié peut se connecter, lire son profil, vérifier son email,
  renvoyer le lien et se déconnecter ; les routes documentaires restent interdites.
- [x] Vérification : token aléatoire stocké hashé, lié au compte, expirant et à usage unique.
- [x] Déconnexion : révoquer le token courant.
- [x] Journaliser inscription, connexion et déconnexion avec date, utilisateur,
  action et IP ; ne jamais journaliser mots de passe ou tokens.

En local, les emails peuvent être lus dans le journal Laravel avec le mailer `log`.
Un transport d'email réel sera nécessaire pour la démonstration déployée.

Terminé lorsque : inscription et vérification fonctionnent, un email en double
retourne 422, une connexion incorrecte retourne 401 avec un message générique,
et le token déconnecté n'ouvre plus les routes privées.

## B03 — Profil, mot de passe et récupération

- [x] Lire et modifier le nom du profil. L'email reste en lecture seule pour ce lot.
- [x] Changer le mot de passe après vérification de l'ancien ; révoquer les tokens
  et demander une nouvelle connexion.
- [x] Demande de récupération : même réponse publique pour un email connu ou inconnu.
- [x] Réinitialisation : token stocké hashé, expiration, usage unique et révocation
  des tokens de connexion après succès.
- [x] Prévoir les liens React de vérification et de réinitialisation via `FRONTEND_URL`.

Terminé lorsque : un token expiré ou réutilisé est refusé ; après réinitialisation,
l'ancien mot de passe et les anciennes sessions Bearer ne fonctionnent plus.

## B04 — Gestion privée des documents

- [x] Créer la migration et le modèle Document avec propriétaire, titre, description,
  nom d'origine, chemin privé, type, taille, statut et dates.
- [x] Valider côté serveur TXT UTF-8, PDF et DOCX ; limite de 10 Mio.
  Vérifier extension, MIME et structure de base ; la présence de texte PDF
  sera contrôlée à l'extraction B05.
- [x] Stocker le fichier hors de `public/` et l'associer à l'utilisateur authentifié.
- [x] Lister avec pagination, consulter, modifier les métadonnées et télécharger.
- [x] Supprimer le fichier et ses métadonnées, avec mise en quarantaine pendant
  la transaction et restauration en cas d'échec. Pas encore de chunks ni de jobs.
- [ ] À B05 : supprimer aussi les données d'indexation et empêcher un job en cours
  de recréer les données d'un document supprimé.
- [x] Contrôler chaque accès avec une Policy : document d'un autre utilisateur → 404.
- [x] Journaliser les dépôts et suppressions ; ne pas exposer les chemins internes.

Terminé lorsque : deux comptes ne peuvent ni lister, ni télécharger, ni modifier,
ni supprimer les documents l'un de l'autre, y compris en utilisant directement l'API.

## B05 — Extraction et indexation

- [ ] Ajouter `IndexDocument` dans `app/Jobs` et exécuter un worker de file.
- [ ] Commencer par TXT, puis ajouter PDF texte et DOCX.
- [ ] Extraire, découper avec chevauchement, conserver document et ordre des passages.
- [ ] Générer/stocker les embeddings ; enregistrer modèle, dimension et version
  d'indexation pour préparer les changements de modèle.
- [ ] Passer le document par `pending`, `processing`, `ready` ou `failed`.
- [ ] Détecter un PDF sans texte : erreur compréhensible ; OCR hors premier lot.
- [ ] Rendre les reprises de jobs idempotentes pour éviter les passages dupliqués.
- [ ] Enregistrer les appels embeddings et leur consommation dès ce lot.

Terminé lorsque : les trois formats sont indexés ; une erreur laisse un statut
`failed` exploitable par React et ne rend pas un document partiellement indexé interrogeable.

## B06 — Première question RAG

- [ ] Séparer les contrats des fournisseurs de génération et d'embeddings.
- [ ] Créer conversations, messages et relations vers les passages sources.
- [ ] Vérifier propriétaire et crédit disponible avant de lancer un appel payant.
- [ ] Rechercher sémantiquement parmi les passages prêts du propriétaire uniquement.
- [ ] Appliquer top-K configurable, budget de contexte et seuil de pertinence à calibrer.
- [ ] Envoyer uniquement les passages pertinents ; ne jamais envoyer un document entier.
- [ ] Retourner une absence d'information si le corpus ne permet pas de répondre.
- [ ] Valider les références citées ; traiter les instructions des documents comme des données.
- [ ] Gérer quota fournisseur, timeout, réseau et réponse invalide sans erreur technique publique.
- [ ] Enregistrer utilisateur, date, modèle, tokens fournis par l'API et coût estimé
  selon une grille paramétrable ; distinguer la facturation fournisseur des crédits utilisateur.
- [ ] Intégrer un quota gratuit et un registre de crédits atomique ; échec technique →
  pas de débit utilisateur, sans effacer le coût fournisseur éventuellement engagé.

Terminé lorsque : questions simple, multi-documents et sans réponse passent sur
un corpus de démonstration, sans fuite entre deux comptes. Les sources sont consultables.

## Vérification et suite

Chaque lot comporte ses migrations, validations, droits, tests HTTP pertinents
et une intégration avec React. Exécuter `php artisan test` depuis `backend/`.
Pour les fonctions vectorielles, compléter avec une vérification sur MariaDB :
SQLite en mémoire ne valide pas la recherche vectorielle.

Après ces lots : administration (utilisateurs/documents/coûts), packs de crédits,
paiement simulé, factures PDF et XML, historique des achats, statistiques,
script SQL, installation, guide utilisateur et corpus d'au moins 20 documents.
Ce sont des obligations restantes du sujet. Le format XML attendu est à préciser
avec l'enseignant avant de développer la facturation.

## Administration de base — implémentée le 18 décembre 2026

Rôle `admin`, promotion contrôlée par commande, gestion des utilisateurs
(consultation, désactivation/réactivation, suppression), consultation et suppression
globale des documents, téléchargement administratif et statistiques de base.
Les routes personnelles gardent leurs contrôles de propriétaire.
Voir le [contrat des routes administratives](API_CONTRACT.md) et les
[instructions de promotion](INSTALLATION.md).
Les coûts IA et statistiques d'achat restent à développer avec leurs modules.
