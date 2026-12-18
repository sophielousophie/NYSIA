# Premières fonctionnalités frontend

Pour le périmètre complet du sujet, consulter la [checklist hors RAG](FEATURES_HORS_RAG.md).

Statut au 17 décembre 2026 : un parcours minimal est implémenté et testé dans le
navigateur : inscription, connexion, page « Bonjour », vérification email, liste
paginée, dépôt et téléchargement des documents, déconnexion. Le fichier téléchargé
a été comparé au fichier déposé avec succès. Lint et compilation passent.

Les listes ci-dessous restent la cible complète : modification du profil,
récupération du mot de passe, modification/suppression documentaire et chat ne
sont pas encore exposés dans ce premier frontend. Le backend B01 à B04 est disponible.

Références : [contrat API](API_CONTRACT.md), [travail backend](BACKEND_FEATURES.md).

## Ordre de réalisation

| Ordre | Lot | Dépendance backend | Résultat attendu |
| --- | --- | --- | --- |
| 1 | F01 — Structure et appels HTTP | Health disponible | Navigation et états communs |
| 2 | F02 — Inscription et connexion | B01+B02 | Accès utilisateur fonctionnel |
| 3 | F03 — Vérification email | B02 | Activation et accès aux documents |
| 4 | F04 — Profil et récupération | B03 | Gestion du compte |
| 5 | F05 — Documents | B04+B05 | Dépôt, consultation et suivi d'indexation |
| 6 | F06 — Chat et sources | B06 | Première réponse RAG consultable |

Commencer F01 et les formulaires F02 avec des données fictives correspondant
au contrat. Brancher chaque écran sur l'API dès que sa route est disponible.

## F01 — Structure de l'application

- [ ] Prévoir une navigation et des pages publiques/privées ; choisir ensemble
  la solution de routage avant d'ajouter une dépendance.
- [ ] Organiser progressivement `src/pages`, `src/components` et `src/services`.
- [ ] Centraliser `fetch` avec `VITE_API_URL`, `Accept: application/json`, gestion
  des erreurs JSON et envoi du Bearer lorsqu'il existe.
- [ ] Ajouter les composants utiles : champ avec label/erreur, bouton avec chargement,
  message d'erreur, confirmation de suppression, état vide.
- [ ] Gérer 401 (retour connexion), 403 (compte non vérifié/inactif), 422 (champs),
  429 (attente), panne réseau et erreurs serveur avec message compréhensible.
- [ ] Prévoir responsive, focus visible, navigation clavier et annonces des états.

Terminé lorsque : l'interface reste utilisable sur mobile et explique une API indisponible.
Ne jamais placer de secrets dans les variables `VITE_*`.

## F02 — Inscription et connexion

Pages proposées : `/inscription`, `/connexion`.

- [ ] Inscription : nom, email, mot de passe et confirmation.
- [ ] Afficher les erreurs serveur sous les champs ; bloquer les doubles soumissions.
- [ ] Après inscription, afficher la confirmation et proposer la connexion.
- [ ] Après connexion, conserver le token en mémoire applicative et charger `/me`.
- [ ] Ne pas stocker ce premier token dans `localStorage` ni dans une URL.
- [ ] Pour ce premier lot, un rechargement complet nécessite une reconnexion.
  Une connexion persistante devra être conçue séparément.
- [ ] Déconnexion : appeler le backend et vider l'état local, même en cas d'erreur réseau.

Terminé lorsque : connexion correcte, identifiants incorrects et déconnexion ont
chacun un comportement clair ; les pages privées ne s'affichent pas sans connexion.
Le contrôle d'accès React est ergonomique ; le backend reste responsable des droits.

## F03 — Vérification email

Page proposée : `/verifier-email`.

- [ ] Après connexion d'un compte non vérifié, proposer le renvoi du lien.
- [ ] Lire email et token du lien, soumettre à l'API seulement après action de
  confirmation ; ne pas journaliser ni transmettre ces paramètres à des services tiers.
- [ ] Après traitement, retirer le token de l'URL et rafraîchir `/me` si connecté.
- [ ] Afficher lien expiré/invalide avec possibilité de renvoi après connexion.
- [ ] Ne pas afficher les documents avant validation email.

Terminé lorsque : un utilisateur suit le lien et accède à ses documents après
connexion ; un lien expiré mène à une action de récupération compréhensible.

## F04 — Profil et mots de passe

Pages proposées : `/profil`, `/mot-de-passe-oublie`, `/reinitialiser-mot-de-passe`.

- [ ] Afficher nom et email ; autoriser la modification du nom dans ce premier lot.
- [ ] Formulaire de changement avec ancien mot de passe et nouveau confirmé.
- [ ] Après changement réussi, vider le token et demander une nouvelle connexion.
- [ ] Demande de récupération : afficher le même message quel que soit l'email.
- [ ] Réinitialisation depuis le lien reçu : email, token et nouveau mot de passe confirmé.
- [ ] Afficher expiration/invalidité sans détails techniques ; retirer le token de l'URL.

Terminé lorsque : les erreurs sont affichées et la connexion avec le nouveau
mot de passe fonctionne après réinitialisation.

## F05 — Documents

Page proposée : `/documents` et détail `/documents/:id`.

- [ ] Afficher la liste paginée : titre, description, date, type et statut.
- [ ] Proposer le dépôt fichier+titre+description, TXT/PDF/DOCX jusqu'à 10 Mio.
- [ ] Utiliser FormData ; laisser le navigateur définir le Content-Type multipart.
- [ ] Afficher les statuts `pending`, `processing`, `ready`, `failed` avec libellés français.
- [ ] Pour l'instant, afficher « En attente d'indexation » pour `pending` sans
  polling permanent : B05 n'est pas implémenté. Une fois B05 connecté, actualiser
  périodiquement les statuts pendant le traitement et arrêter au démontage.
- [ ] Permettre modification des métadonnées, téléchargement authentifié via
  `fetch`/Blob et suppression après confirmation.
- [ ] Prévoir liste vide, erreur de format/taille, échec d'extraction et document absent.

Terminé lorsque : un document déposé apparaît, passe à prêt ou échec, et peut
être modifié, téléchargé et supprimé. L'état affiché suit la réponse réelle du backend.

## F06 — Chat, historique et sources

Page proposée : `/assistant`.

- [ ] Créer/ouvrir une conversation et afficher son historique paginé.
- [ ] Envoyer une question une seule fois ; afficher l'attente de réponse.
- [ ] Afficher réponse et sources cliquables (document, passage, page si disponible).
- [ ] Distinguer une réponse fondée et une absence d'information documentaire.
- [ ] Afficher quota épuisé, timeout et panne fournisseur sans exposer de détails internes.
- [ ] Ne pas réessayer automatiquement un POST payant après timeout : une réponse
  peut avoir été produite malgré la perte réseau ; recharger d'abord l'historique.
- [ ] Afficher les réponses comme texte ou Markdown rendu de manière sûre,
  sans injecter de HTML arbitraire issu du modèle ou des documents.

Terminé lorsque : une question retourne une réponse sourcée, une question hors
corpus produit un message adapté et les sources sont accessibles au propriétaire.

## Vérification et suite

Pour chaque écran, vérifier succès, chargement, erreur, état vide et version mobile.
Exécuter `npm run lint` et `npm run build` depuis `frontend/`.

Les écrans d'achat, de facture, d'administration et de statistiques viendront
ensuite. Ils restent obligatoires ; leurs contrats seront détaillés avec les lots backend.

## Administration minimale — implémentée le 18 décembre 2026

Le bouton **Administration** apparaît après connexion d'un compte actif et
vérifié ayant le rôle `admin`. L'écran conserve le style simple des autres pages :
compteurs de base, listes paginées, détails, désactivation/réactivation de compte,
suppression avec confirmation, téléchargement et suppression des documents globaux.
Les comptes administrateurs sont protégés. Les coûts IA ne sont pas encore affichés.
