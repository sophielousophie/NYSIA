# Fonctionnalités à produire — frontend et backend hors RAG

Référentiel établi le 17 décembre 2026 à partir du sujet « Assistant Métier
Intelligent pour PME » transmis dans la conversation, sections 1 à 23.
Le fichier original du sujet n'est plus présent dans le dépôt. Les numéros de
sections ci-dessous renvoient au sujet transmis, pas aux autres fichiers Markdown.

Ce document couvre les obligations hors réalisation du pipeline RAG. Il complète
les plans des [premiers lots backend](BACKEND_FEATURES.md) et
[frontend](FRONTEND_FEATURES.md). Le [contrat API](API_CONTRACT.md) décrit les
routes déjà disponibles ; les nouvelles routes resteront à définir avant codage.

## Périmètre et suivi

- **Inclus** : comptes, documents et extraction de texte, administration,
  achats, facturation, API, sécurité, traçabilité, infrastructure et livrables.
- **Inclus comme intégration avec le responsable IA** : chat et historique,
  affichage des sources, configuration des fournisseurs, erreurs et coûts IA,
  contrôle des crédits avant une question. Ces obligations ne disparaissent pas
  lorsque le développement du RAG est confié à une autre personne.
- **Exclus du développement décrit ici** : découpage en chunks, embeddings,
  stockage et comparaison vectoriels, top-K, sélection des passages, construction
  du contexte documentaire et génération de la réponse à partir de ces passages.
- Le projet accueille plusieurs comptes, avec un corpus privé par propriétaire.
  Multi-entreprises et partage restent des bonus.

Les cases cochées correspondent au code observé dans le dépôt à cette date.
Elles ne certifient pas le fonctionnement sur le VPS ni une nouvelle exécution
des tests. Une fonctionnalité est terminée de bout en bout lorsque backend,
frontend et vérification d'intégration sont achevés.

Les mécanismes proposés (transactions, confirmation de suppression, affichage
explicite des états) précisent comment rendre les exigences utilisables et fiables.
Ils ne constituent pas tous des lignes supplémentaires du cahier des charges.

## Vue d'ensemble

| Domaine obligatoire | Backend actuel | Frontend actuel | Reste principal |
| --- | --- | --- | --- |
| Comptes | Implémenté pour le premier périmètre de profil | Inscription/connexion/vérification présentes | Profil et mots de passe dans React, vrais emails déployés |
| Documents | CRUD et téléchargement privés présents | Dépôt, liste et téléchargement présents | Modification/suppression/détail dans React et extraction texte |
| Administration | Rôle, comptes/documents et statistiques de base présents | Écran minimal présent | Coûts IA et statistiques des futurs modules |
| Crédits et achats | Absent | Absent | Quota gratuit, offre, paiement et attribution des droits |
| Facturation | Absente | Absente | PDF, XML et historique des achats |
| Intégration IA hors pipeline | Variables `.env` préparées | Absent | Chat, historique, erreurs, consommation et coûts |
| API REST minimale du sujet | Bearer et documents présents | Appels comptes/documents présents | Endpoint d'historique IA |
| Journalisation | Comptes et dépôt/suppression présents | Aucune consultation dédiée | Requêtes IA et achats |
| Sécurité et déploiement | Protections locales présentes | Interface minimale | Validation globale, HTTPS et configuration réelle des VPS |

## 1. Comptes et profil — sujet §5 et §19

### Backend

- [x] Créer un compte avec email unique comme identifiant et mot de passe hashé.
- [x] Normaliser l'email, valider côté serveur et refuser les doublons.
- [x] Vérifier l'adresse email avec lien expirant et à usage unique ; permettre le renvoi.
- [x] Connecter et déconnecter avec tokens Bearer expirants/révocables.
- [x] Lire le profil et modifier le nom ; l'email est actuellement en lecture seule.
- [x] Changer le mot de passe après contrôle de l'ancien.
- [x] Demander et utiliser un lien de réinitialisation de mot de passe oublié.
- [x] Révoquer les tokens après changement ou réinitialisation du mot de passe.
- [x] Refuser les comptes désactivés et limiter les tentatives sensibles.
- [ ] Configurer et vérifier l'envoi réel des emails sur l'environnement de démonstration.
- [ ] Confirmer les champs de profil retenus pour la livraison : le sujet impose
  la modification du profil, sans imposer explicitement le changement d'email.
  Si ce dernier est ajouté, prévoir unicité et nouvelle vérification.

### Frontend

- [x] Inscription, confirmation de création et connexion.
- [x] Page connectée avec nom/email et déconnexion.
- [x] Confirmation du lien de vérification, renvoi et actualisation du profil.
- [ ] Écran de profil avec formulaire de modification et retour de succès/erreur.
- [ ] Formulaire de changement de mot de passe avec confirmation.
- [ ] Écran « Mot de passe oublié » et confirmation générique d'envoi.
- [ ] Écran de réinitialisation depuis le lien reçu et gestion du lien invalide/expiré.
- [ ] Relier les écrans par une navigation cohérente et gérer les accès privés.

**Validation** : créer un compte, recevoir et utiliser le lien, se connecter,
modifier le profil, changer/récupérer le mot de passe et se déconnecter. Vérifier
les erreurs de saisie, email en double, mauvais identifiants, lien expiré et compte inactif.
La persistance de connexion après rechargement est un choix de produit, pas une
exigence explicite du sujet ; la première interface utilise un token en mémoire.

## 2. Documents et extraction — sujet §2, §6 et §19

### Backend

- [x] Déposer des fichiers TXT, PDF et DOCX, avec validation serveur du type et de la taille.
- [x] Associer chaque fichier à son propriétaire authentifié et le stocker hors du répertoire public.
- [x] Conserver titre, description, date d'ajout et propriétaire, ainsi que les informations techniques utiles.
- [x] Lister les documents du propriétaire, consulter leurs métadonnées et les modifier.
- [x] Télécharger un fichier après authentification et contrôle des droits.
- [x] Supprimer le fichier et ses métadonnées avec gestion des échecs de transaction.
- [x] Refuser les accès directs aux fichiers d'un autre utilisateur, même avec un ID connu.
- [ ] Extraire et conserver le texte des TXT, PDF texte et DOCX.
- [ ] Détecter un fichier sans texte exploitable, notamment un PDF scanné, et retourner un état compréhensible.
- [ ] Exécuter les traitements longs sans bloquer la requête ; fiabiliser échecs et reprises.
- [ ] Exposer un état de traitement exact. Aujourd'hui les fichiers restent `pending`.
- [ ] Définir avec le responsable RAG le transfert du texte extrait et la suppression des données dérivées.

### Frontend

- [x] Déposer un fichier avec titre et consulter une liste paginée.
- [x] Télécharger un document avec le token Bearer.
- [ ] Ajouter le champ description au dépôt.
- [ ] Afficher les métadonnées utiles : titre, description, date d'ajout et état de traitement.
- [ ] Consulter le détail d'un document ; le téléchargement permet déjà de consulter son contenu original.
- [ ] Modifier titre/description sans remplacer le fichier dans ce premier périmètre.
- [ ] Supprimer après confirmation et actualiser la liste.
- [ ] Afficher le traitement en cours et l'échec d'extraction quand ces états seront disponibles.
- [ ] Gérer fichier absent, format refusé, taille excessive, liste vide et erreur réseau.

**Validation** : tester les trois formats et deux comptes distincts. A ne voit et
ne peut ni modifier, ni télécharger, ni supprimer les documents de B. L'extraction
doit fournir du texte réel. L'OCR des PDF scannés est un bonus, pas un prérequis.

## 3. Espace administrateur — sujet §14

### Backend

- [x] Introduire une distinction utilisateur/administrateur et protéger chaque route administrative.
- [x] Prévoir un moyen contrôlé de créer le premier administrateur, sans champ de rôle libre à l'inscription.
- [x] Lister et consulter les utilisateurs.
- [x] Désactiver un compte ; bloquer aussi les tokens déjà émis. Le refus des comptes inactifs existe déjà.
- [x] Supprimer un compte et traiter ses données associées selon une règle définie pour le projet.
- [x] Consulter les documents de tous les utilisateurs dans le périmètre administrateur.
- [x] Supprimer un document avec son fichier et ses données dérivées.
- [x] Fournir les statistiques de base : comptes, actifs/inactifs, emails vérifiés, administrateurs, documents et stockage.
- [ ] Compléter avec les statistiques IA et achats lors de la création de ces modules.
- [ ] Fournir le suivi des coûts IA par période, utilisateur et modèle.

### Frontend

- [x] Navigation et pages réservées à l'administrateur.
- [x] Liste des utilisateurs et actions de désactivation/suppression avec confirmation.
- [x] Liste des documents avec propriétaire, métadonnées et action de suppression.
- [x] Tableau de bord des statistiques globales.
- [ ] Écran de consommation/coûts IA avec totaux et filtres utiles.
- [x] Afficher clairement les erreurs de droits et les résultats des opérations.

**Validation** : un utilisateur ordinaire ne peut pas appeler ces routes en
contournant l'interface. L'accès global de l'administrateur ne doit pas élargir
le corpus interrogeable par un utilisateur ordinaire.
Le tableau de bord avancé est un bonus ; les statistiques globales de base sont obligatoires.

Implémenté le 18 décembre 2026 : routes séparées `/api/v1/admin/*`, rôle
non modifiable par l'utilisateur, commande `admin:promote`, révocation des tokens
à la désactivation et protection des comptes administrateurs contre suppression.
La suppression d'un compte purge actuellement ses fichiers et données de compte ;
les données IA et de facturation seront prises en charge avec ces futurs modules.

## 4. Quota gratuit, crédits et paiement — sujet §16 et §15

Le sujet demande l'achat d'un **pack de crédits OU un abonnement** au-delà du
quota gratuit. Les deux ne sont pas imposés. Le choix proposé pour commencer
est un pack de crédits et un paiement simulé fonctionnel.

### Backend

- [ ] Attribuer et suivre un nombre limité de requêtes gratuites par utilisateur.
- [ ] Définir le décompte et exposer le solde de requêtes/crédits utilisables.
- [ ] Contrôler le solde côté serveur avant une question et refuser le dépassement.
- [ ] Définir une offre de packs (ou d'abonnement si l'équipe choisit cette option).
- [ ] Créer un achat avec utilisateur, offre, montant, devise et état du paiement.
- [ ] Implémenter une validation de paiement simulée qui aboutit réellement à des crédits utilisables.
- [ ] Calculer prix et crédits côté serveur ; ignorer un montant fourni par React.
- [ ] Attribuer les crédits une seule fois après confirmation ; gérer doubles clics et requêtes répétées.
- [ ] Débiter de façon atomique pour éviter les dépassements lors de questions simultanées.
- [ ] Définir le traitement des questions échouées avec le responsable IA ; distinguer coût fournisseur et débit utilisateur.
- [ ] Journaliser l'achat de crédits avec date, utilisateur, action et IP.

### Frontend

- [ ] Afficher le quota/solde et un message lorsque les requêtes gratuites sont épuisées.
- [ ] Présenter l'offre choisie : prix, crédits inclus ou conditions de l'abonnement.
- [ ] Déclencher le parcours d'achat et afficher attente, confirmation et échec.
- [ ] Actualiser le solde après un achat réussi et permettre de reprendre les questions.
- [ ] Identifier le paiement comme simulé dans la version de démonstration.

**Validation** : épuiser le quota gratuit, acheter, constater les crédits ajoutés,
puis rendre une nouvelle question possible. Une confirmation répétée ne crédite pas deux fois.
Stripe Sandbox est une plus-value, pas une condition de la note de base.

## 5. Factures et historique des achats — sujet §17

### Backend

- [ ] Générer une facture PDF après chaque achat confirmé.
- [ ] Générer la facture électronique XML conforme au format attendu par l'enseignant.
- [ ] Associer facture et achat au bon utilisateur ; conserver les montants facturés.
- [ ] Fournir l'historique des achats et les références de leurs factures.
- [ ] Protéger la consultation et les téléchargements PDF/XML par propriétaire.
- [ ] Éviter les factures dupliquées lors d'une reprise de confirmation de paiement.

### Frontend

- [ ] Afficher l'historique : date, offre, montant, état et référence de facture.
- [ ] Télécharger la facture PDF et le fichier XML pour chaque achat confirmé.
- [ ] Donner accès aux factures après confirmation d'achat et gérer une génération en échec.

**Validation** : un achat confirmé possède ses deux fichiers et apparaît dans
l'historique du propriétaire ; un autre compte ne peut pas les télécharger.
Le sujet ne précise pas le schéma XML : le faire confirmer avant développement.
Un XML arbitraire ne démontre pas à lui seul la conformité demandée.

## 6. Intégration de l'assistant, historique et coûts — sujet §7, §10 à §13, §15 et §18

Cette section définit le travail autour du RAG. Le responsable de cette checklist
peut fournir stockage, API et écrans ; le responsable RAG fournit les résultats,
sources et mesures d'usage. La génération n'est pas à réimplémenter ici.

### Backend hors pipeline

- [ ] Stocker les conversations/questions/réponses avec leur propriétaire et leurs dates.
- [ ] Exposer l'historique IA uniquement à son propriétaire, y compris via API REST.
- [ ] Enregistrer les références des sources fournies par le moteur pour les restituer au frontend.
- [ ] Séparer les paramètres du modèle de génération et du modèle d'embeddings.
- [x] Préparer dans `.env.example` les variables `LLM_PROVIDER`, `LLM_API_URL`,
  `LLM_API_KEY`, `LLM_MODEL`, `EMBED_PROVIDER`, `EMBED_API_URL`, `EMBED_API_KEY`,
  `EMBED_MODEL`, `EMBED_DIM` et `RAG_TOP_K`.
- [ ] Rendre cette configuration effective via des adaptateurs : changer de fournisseur
  ne doit pas imposer de modifier le code métier. Les variables seules ne suffisent pas.
- [ ] Traduire quota fournisseur, timeout, indisponibilité, erreur réseau et réponse
  invalide en erreurs publiques compréhensibles, sans détail technique.
- [ ] Pour **chaque appel IA**, enregistrer utilisateur, date, modèle et tokens
  consommés tels que renvoyés par l'API ; inclure les appels embeddings concernés.
- [ ] Calculer un coût estimé avec une grille tarifaire paramétrable ; conserver
  les tarifs appliqués pour préserver l'historique quand les prix changent.
- [ ] Rendre usage et coûts visibles à l'administrateur.
- [ ] Journaliser les requêtes IA avec date, utilisateur, action et IP.
- [ ] Relier le contrôle des crédits au déclenchement de la requête.

### Frontend

- [ ] Fournir une interface de discussion : saisie, attente et affichage de la réponse.
- [ ] Consulter l'historique personnel des échanges.
- [ ] Afficher les documents/passages utilisés comme sources et permettre leur consultation autorisée.
- [ ] Afficher l'absence d'information quand le moteur ne trouve pas de réponse dans les documents.
- [ ] Afficher les erreurs IA et le quota épuisé sans message technique fournisseur.
- [ ] Éviter les doubles envois et les reprises automatiques qui déclencheraient une nouvelle dépense.
- [ ] Afficher la consommation et les coûts dans l'espace administrateur.

**Validation** : intégrer des résultats et erreurs de test, puis les vraies réponses
du responsable RAG. Vérifier historique privé, sources affichées, absence de réponse,
usage provenant des API et coût visible dans l'administration. Le coût estimé est
une donnée comptable de consommation IA, distincte du prix de vente d'un pack.

## 7. API REST et traçabilité — sujet §15 et §18

### Minimum REST imposé

- [x] Authentification par token Bearer ; une session web par cookie seule ne suffit pas.
- [x] Liste des documents du propriétaire.
- [x] Ajout d'un document.
- [x] Suppression d'un document.
- [ ] Consultation de l'historique IA du propriétaire.

Les endpoints de profil, modification/téléchargement de documents, achats,
factures et administration doivent également être exposés pour le frontend React.
Ce sont des besoins de notre architecture, au-delà de la liste REST minimale du sujet.

### Journal d'audit

- [x] Date, utilisateur, action et IP dans les événements déjà journalisés.
- [x] Création de compte, connexion et déconnexion.
- [x] Dépôt et suppression de document.
- [ ] Requête IA.
- [ ] Achat de crédits.
- [ ] Compléter ces événements dans les nouveaux services et protéger les logs des accès publics.

Le sujet impose la journalisation, mais pas un écran de consultation des logs.
Un tel écran administratif est une amélioration possible, pas un manque obligatoire.
Ne pas enregistrer de mot de passe, clé fournisseur ou token dans le journal d'audit.
Le mailer de développement `log` écrit les liens sensibles dans les logs locaux :
utiliser un mailer réel pour la démonstration déployée.

## 8. Sécurité et qualité de l'interface — sujet §3, §5, §11 et §19

### Backend

- [x] Hashage des mots de passe et validation serveur sur les routes actuelles.
- [x] Contrôle de propriété pour le CRUD et le téléchargement documentaire.
- [x] Erreurs JSON sans trace technique dans les réponses actuelles.
- [ ] Appliquer les validations et droits à toutes les futures routes, notamment admin/achats/factures.
- [ ] Vérifier l'usage de requêtes SQL préparées/paramétrées partout ; ne jamais concaténer les entrées dans le SQL.
- [ ] Couvrir la protection CSRF exigée par le sujet : les routes actuelles utilisent
  un Bearer explicite sans authentification automatique par cookie ; toute route
  future authentifiée par cookie/session doit avoir sa protection CSRF. Documenter
  ce choix d'architecture pour la soutenance et vérifier tous les points d'entrée.
- [ ] Vérifier la protection XSS sur l'ensemble des données rendues, y compris réponses IA et métadonnées.
- [ ] Garder fichiers, secrets et journaux privés ; configurer les droits du serveur.
- [ ] Tester refus des tokens invalides/expirés, accès inter-utilisateurs et accès administratifs interdits.

### Frontend

- [ ] Livrer tous les écrans obligatoires utilisables sur mobile et ordinateur.
- [ ] Afficher états de chargement, erreurs de validation, succès et listes vides.
- [ ] Traiter les erreurs réseau et serveur proprement sur chaque parcours.
- [ ] Échapper les contenus reçus ; aucun HTML arbitraire injecté depuis documents ou IA.
- [ ] Ne conserver aucun secret fournisseur dans le navigateur ou les variables `VITE_*`.
- [ ] Ajouter les confirmations utiles pour supprimer un document ou un compte.
- [ ] Vérifier labels de formulaires, navigation clavier et focus visible.

**Validation** : parcourir les fonctionnalités avec deux utilisateurs et un
administrateur, sur mobile et ordinateur. Masquer un bouton ne remplace jamais
le contrôle de droits backend. Les protections présentes sur le socle ne valent
pas validation automatique des modules à venir.

## 9. Infrastructure, gestion de projet et livrables — sujet §3, §4, §20 et §22

### Infrastructure et exploitation

- [ ] Vérifier les VPS sous Debian 13, Apache 2, PHP à jour et MariaDB.
- [ ] Activer HTTPS obligatoire avec certificat Let's Encrypt ou équivalent et vérifier les accès réels.
- [ ] Configurer Apache vers `backend/public/` et servir le frontend compilé.
- [ ] Prévoir les liens React profonds (vérification/réinitialisation) dans la configuration du serveur.
- [ ] Configurer `.env` serveur, CORS, vrais emails, permissions de stockage et limites d'upload.
- [ ] Activer le worker pour l'extraction quand il sera implémenté.
- [ ] Vérifier une installation neuve et l'accès aux parcours sur l'environnement de démonstration.

### Gestion de projet et livraison

- [ ] Choisir et documenter le nom de l'équipe.
- [x] Utiliser Git ; continuer à produire des commits relisibles.
- [ ] Fournir un code source structuré et commenté là où l'explication est utile.
- [ ] Finaliser la documentation d'installation ; le guide local existe dans [INSTALLATION.md](INSTALLATION.md).
- [ ] Fournir un script SQL de création de base. Les migrations Laravel ne remplacent pas ce livrable explicite.
- [ ] Produire un guide utilisateur couvrant comptes, documents, achats/factures et administration.
- [ ] Préparer une démonstration fonctionnelle et une présentation de l'architecture.
- [ ] Préparer avec le responsable IA/RAG la présentation dédiée à cette partie.
- [ ] Constituer un corpus réaliste d'au moins 20 documents variés, sur plusieurs dizaines de pages.
- [ ] Préparer avec le responsable RAG les questions de soutenance : simple,
  multi-documents et information absente du corpus. Leur exécution dépend du moteur RAG.

## 10. Bonus à traiter après les obligations — sujet §2, §6, §9, §16 et §21

| Bonus du sujet | Travail possible hors pipeline RAG |
| --- | --- |
| Double authentification 2FA | Backend d'enrôlement/vérification et écrans de connexion/récupération |
| OCR des PDF scannés | Extraction OCR et affichage de son état |
| Multi-entreprises et partage documentaire | Organisations, membres, permissions et écrans de partage |
| Signature électronique | Parcours de signature et stockage de la preuve |
| Tableau de bord avancé | Analyses et filtres au-delà des statistiques globales obligatoires |
| Notifications temps réel | Événements backend et affichage React |
| Swagger / OpenAPI | Documentation formelle des endpoints |
| Dockerisation complète | Frontend, backend, worker et base ; le Compose actuel ne contient que MariaDB |
| Tests automatisés | Étendre les tests existants aux modules restants ; ils sont déjà présents sur comptes/documents |
| Stripe Sandbox | Remplacer le paiement simulé par une intégration de test avec confirmation serveur fiable |

Index ANN natif, recherche hybride et reranking sont aussi des bonus du sujet,
mais relèvent du responsable RAG et ne sont pas détaillés dans ce document.
La présence de MariaDB reste obligatoire ; la mention de PostgreSQL pour les
vecteurs dans le sujet n'autorise pas à remplacer l'infrastructure imposée.

## 11. Ordre conseillé pour terminer le périmètre hors RAG

| Priorité | Backend | Frontend | Critère de sortie |
| --- | --- | --- | --- |
| 1 | Stabiliser les API comptes/documents existantes | Profil, mots de passe, description, détail, modification et suppression documentaire | Tous les parcours comptes/documents sont utilisables |
| 2 | Extraction TXT/PDF texte/DOCX et états fiables | Affichage du traitement et des échecs | Le texte est réellement extrait dans les trois formats |
| 3 | Rôle admin et gestion des utilisateurs/documents | Écrans admin et statistiques de base | L'admin gère les données sans exposer ses droits aux utilisateurs |
| 4 | Quota, packs et paiement simulé | Solde, offre et achat | Un achat recharge une seule fois les crédits |
| 5 | PDF, XML et historique d'achats | Historique et téléchargements des factures | Les deux formats existent après chaque achat |
| 6 | Historique IA, journalisation et stockage des coûts | Chat, sources, historique et coûts admin | Intégration avec les réponses du responsable RAG |
| 7 | Vérification globale, HTTPS, SQL et installation | Responsive et parcours complets | Installation neuve et démonstration reproductibles |

Définir dès maintenant les contrats partagés avec le responsable RAG pour éviter
qu'il attende la fin des autres modules : texte extrait, propriétaire, suppression,
crédits, événements d'usage, erreurs et sources. Les statistiques IA et les coûts
administratifs pourront être complétés lors de cette intégration.
