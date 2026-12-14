# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | tokynomenjanahary210-oss |
| ETU 1 (numéro étudiant du membre 1) | 4332 |
| Membre 2 (user git) | andriamalazaonydahmyan-code |
| ETU 2 (numéro étudiant du membre 2) | 4138 |
| Contexte choisi (gargote, papeterie, autre) | Autre : salle de studio musical |
| Nom du projet | StudioFlow |
| Adresse du dépôt Git | https://github.com/tokynomenjanahary210-oss/studioflow.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :**

Le premier prérequis parle d’un parcours de commande avec lignes `order_line`. Dans StudioFlow, le parcours courant est celui des réservations : les contrôleurs calculent le montant depuis les tarifs de salle et les prestations, tandis que `order_line` reste dans le schéma et les données de démonstration, sans être utilisé par les contrôleurs. Il faut confirmer avec le binôme si cette évolution du sujet est acceptée avant de valider ce prérequis. Les prérequis de recherche/tri, suppression logique, tableau de bord/profil et documentation existent dans le code, mais les cases restent à cocher après leur démonstration par le binôme.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 2026-12-11 |
| 2 | Vérification de l'adresse e-mail | Terminé | 2026-12-11 |
| 3 | Journal des actions sensibles | Terminé | 2026-12-11 |
| 4 | Historique des changements de statut des commandes | Terminé | 2026-12-11 |
| 5 | Tests de sécurité de la partie 1 | En cours | … |
| 6 | Jalon de la partie 1 | En cours | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-11 | Les deux |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-11 | Les deux |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-11 | Les deux |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-11 | Les deux |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-11 | Les deux |
| Message identique que le compte existe ou non | [x] | 2026-12-11 | Les deux |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-11 | Les deux |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes, pour limiter la durée d'usage d'un lien envoyé à une boîte e-mail.
- Jeton stocké en clair ou haché, avec la raison : haché avec SHA-256 ; seul le hash est conservé en base.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé dans `storage/mails.log`, hors de `public/`.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien expire afin qu'une demande ancienne ne reste pas exploitable. Il est invalidé après usage afin qu'un lien retrouvé ne puisse pas réinitialiser plusieurs fois le compte. Les anciens liens du même compte sont aussi annulés lors d'une réinitialisation réussie.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-12-11 | Les deux |
| Lien de vérification envoyé à l'inscription | [x] | 2026-12-11 | Les deux |
| Renvoi possible du lien | [x] | 2026-12-11 | Les deux |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-12-11 | Les deux |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 2026-12-11 | Les deux |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 2026-12-11 | Les deux |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un nouveau compte peut se connecter et consulter les pages publiques, mais ne peut pas créer une réservation côté serveur tant que `email_verified_at` est vide. Cette règle conserve une navigation simple tout en bloquant l'action sensible demandée.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-11 | Les deux |
| Connexions échouées enregistrées | [x] | 2026-12-11 | Les deux |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-11 | Les deux |
| Changements de rôle enregistrés | [x] | 2026-12-11 | Les deux |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 2026-12-11 | Les deux |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-11 | Les deux |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-11 | Les deux |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée | Repérer les essais de mot de passe sans enregistrer le mot de passe. |
| Suppression logique | Identifier qui a retiré une fiche client. |
| Changement de rôle | Suivre l'attribution ou le retrait des droits. |
| Réinitialisation du mot de passe | Repérer une prise de compte ou une demande légitime. |
| Changement d'adresse e-mail | Suivre les demandes et confirmations de modification d'adresse. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-11 | Les deux |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-11 | Les deux |
| Affichage chronologique dans le détail d'une commande | [x] | 2026-12-11 | Les deux |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-11 | Les deux |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `en_attente` | `confirmee` | Gestionnaire, administrateur |
| `en_attente` | `annulee` | Gestionnaire, administrateur, client propriétaire |
| `confirmee` | `terminee` ou `annulee` | Gestionnaire, administrateur |
| `terminee`, `annulee` | Aucun | Personne |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Réussi sur une copie temporaire isolée : refus avec message clair |
| Jeton de réinitialisation déjà utilisé | Refusé | Réussi sur une copie temporaire isolée : seconde utilisation refusée |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Réussi sur une copie temporaire isolée : même message pour adresse connue, inconnue et demande limitée |
| Plusieurs demandes rapprochées | Limite appliquée | Réussi sur une copie temporaire isolée : après trois demandes, aucun nouveau lien n’est créé |
| Accès au journal avec un compte non administrateur | Refus (403) | Réussi sur une copie temporaire isolée : rôle utilisateur refusé en 403 ; consultation et filtre admin vérifiés |
| Changement de statut non autorisé par un utilisateur | Refus | Réussi sur une copie temporaire isolée : client refusé, transition invalide refusée et transition valide historisée |

**Autres tests réalisés :** jeton de vérification d’e-mail valide, expiré et déjà utilisé ; ancienne adresse conservée pendant une demande de changement, puis remplacée seulement après confirmation ; réservation bloquée pour un compte non vérifié ; syntaxe PHP vérifiée sur les fichiers du projet. Tous les scénarios fonctionnels ont été exercés sur une copie temporaire de la base, sans toucher à la base du projet. La démonstration via navigateur et la validation par les deux membres restent à faire.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] Migration `008_account_security.sql` ajoutée et base reconstruite
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) entièrement testées en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Copilot | Implémenter les fonctions niveau 3 en restant compatible avec le code existant | Syntaxe PHP, reconstruction SQLite et routes testées | Résultats vérifiés et ajustés |
| 5 | ChatGPT/Codex | Revoir et vérifier les scénarios de sécurité de la partie 1 | Contrôleurs exercés sur une copie SQLite temporaire ; syntaxe PHP vérifiée | Résultats consignés dans ce suivi ; démonstration à refaire par le binôme |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une réponse de l'IA peut être inadaptée si elle propose une modification qui contredit une migration déjà appliquée. Ici, la vérification consiste à reconstruire la base avec `php bin/init_db.php` et à tester les routes avant de conserver le code.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | À compléter | Migration 008, sécurité des comptes, journal, historique des statuts | Tests navigateur détaillés | Vérification complète à poursuivre |
| 2026-12-14 | À compléter | Tests des contrôleurs sur copie temporaire isolée, vérification de la syntaxe PHP | Démonstration navigateur et validation par le binôme | Parcours HTTP à confirmer |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Fonctionnalités, migration et vérifications |
| Membre 2 (ETU 2) | Tests, fiche et validation finale |

---

## Bilan de la partie 1

**Points réussis :** Migration simple, jetons hachés, liens simulés hors du dossier public, journal filtrable et historique des statuts.

**Difficultés principales :** Faire évoluer les données existantes sans casser les migrations déjà appliquées et garder les règles de rôle cohérentes.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Les liens temporaires doivent être hachés ou invalidés, les contrôles sensibles doivent être côté serveur et les actions importantes doivent être traçables.

**Points à reprendre avec l'enseignant :** Choix entre un envoi réel d'e-mail et l'envoi simulé accepté dans le cadre pédagogique.
