# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | tokynomenjanahary210-oss |
| ETU 1 (numéro étudiant du membre 1) | À compléter par le membre 1 |
| Membre 2 (user git) | À compléter par le membre 2 |
| ETU 2 (numéro étudiant du membre 2) | À compléter par le membre 2 |
| Contexte choisi (gargote, papeterie, autre) | Autre : gestion d’un studio musical |
| Nom du projet | StudioFlow |
| Adresse du dépôt Git | https://github.com/tokynomenjanahary210-oss/studioflow |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql` et des migrations
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** relancer et vérifier le scénario complet après les dernières migrations ; le serveur doit être lancé avec `php -S localhost:8000 -t public` depuis la racine du projet.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | En cours | — |
| 2 | Commandes et lignes de commande (adaptées aux réservations) | En cours | — |
| 3 | Tri, recherche et filtres | En cours | — |
| 4 | Formulaires complets | En cours | — |
| 5 | Suppression logique et suppression définitive | En cours | — |
| 6 | Tableau de bord | En cours | — |
| 7 | Profil et paramètres | En cours | — |
| 8 | Navigation et retours à l'utilisateur | En cours | — |
| 9 | Design finalisé | En cours | — |
| 10 | Jalon final et démonstration | À faire | — |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 2026-12-11 | À compléter |
| Liste des produits avec leur catégorie | [ ] | À vérifier dans le navigateur | À compléter |
| Détail d'un produit | [ ] | À vérifier dans le navigateur | À compléter |
| Création et modification d'un produit (prix, stock, catégorie) | [ ] | À vérifier dans le navigateur | À compléter |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [ ] | À vérifier dans le navigateur | À compléter |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Les clés étrangères de `product.category_id` empêchent de référencer une catégorie inexistante et `ON DELETE RESTRICT` protège les catégories liées. Le prix et le stock doivent être des entiers positifs ou nuls ; l’unité est limitée à `heure`, `titre` ou `jour`. Le stock a été ajouté par une migration additive avec une valeur initiale de 0, car aucune quantité n’était enregistrée auparavant. Le catalogue vient d’être implémenté ; les parcours client et gestionnaire restent à vérifier avant de cocher les fonctions.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | — | — |
| Création d'une commande avec plusieurs lignes (réservation avec plusieurs prestations) | [x] | — | — |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | — | — |
| Total recalculé lors de la modification d'une réservation et de ses prestations | [x] | — | — |
| Statuts équivalents (en attente, confirmée, terminée, annulée) et changements de statut | [x] | — | — |
| Liste et détail d'une réservation avec le client et les prestations | [x] | — | — |
| Un utilisateur ne voit et n’annule que ses propres réservations | [x] | — | — |
| Annulation d'une réservation par le gestionnaire | [x] | — | — |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Dans StudioFlow, une commande correspond à une réservation. Le montant de la salle est calculé avec le tarif horaire enregistré et la durée ; les prestations facultatives sont ajoutées à ce montant. Les lignes de prestation conservent leur tarif unitaire au moment de la réservation, afin que les tarifs modifiés plus tard ne changent pas l’historique.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Le contrôle de propriété est appliqué par les requêtes de réservation du client. Un essai complet avec deux comptes clients différents reste à faire et à noter par le binôme.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur les listes clients, réservations et produits (côté serveur) | [ ] | Code présent, essai navigateur à faire | À compléter |
| Recherche textuelle avec délai de déclenchement | [ ] | Code présent, essai navigateur à faire | À compléter |
| Filtres (statut, date, catégorie) | [ ] | Code présent, essai navigateur à faire | À compléter |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | — | — |
| Message clair quand aucun résultat ne correspond | [x] | — | — |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Les valeurs du formulaire GET (`q`, `status`, `from`, `to`, `sort`, `dir`) sont validées et transformées en conditions SQL paramétrées. La liste applique ces conditions, le tri autorisé et la pagination ; les paramètres sont conservés dans les liens de tri et de page.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** à faire et à mesurer par le binôme.

---

## Étape 4 : Formulaires complets

- [ ] Message d'erreur affiché près du champ concerné (ajouté aux formulaires produit, client, inscription, connexion et profil ; reste à étendre aux formulaires de réservation et d’administration)
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton CSRF)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [ ] Règles de validation de chaque formulaire listées dans le tableau ci-dessous (tableau encore partiel)

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Produit | Catégorie requise, nom requis, prix et stock entiers positifs ou nuls, unité autorisée | Résumé des erreurs en haut du formulaire |
| Client | Nom requis ; adresse e-mail validée si renseignée | Résumé des erreurs en haut du formulaire |
| Inscription | Contact et artiste requis, e-mail valide, mot de passe confirmé et longueur minimale | Résumé des erreurs en haut du formulaire |
| Réservation | Salle et client valides, début futur, durée entière positive, équipement/prestations actifs et créneau disponible | Résumé des erreurs en haut du formulaire |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées (`user`, `customer`, `product`, `orders`)
- [ ] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne pour toutes les entités (c’est fait pour les clients ; les produits et réservations n’ont pas encore ce parcours de suppression)
- [x] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Les clés étrangères bloquent la suppression définitive d’un client, d’un produit ou d’une réservation encore lié à des données (`RESTRICT`). Les lignes liées à une réservation sont supprimées en cascade quand la réservation est supprimée définitivement. La suppression habituelle d’un client est logique ; la suppression logique des produits et des réservations reste à compléter.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Réservations du jour | [x] | — | — |
| Chiffre d'affaires | [x] | — | — |
| Réservations en attente | [x] | — | — |
| Choix de la période | [x] | — | — |
| Graphique d'évolution adapté à la donnée | [ ] | À faire | À compléter |
| Totaux identiques à ceux des listes | [ ] | À vérifier | À compléter |

**Type de graphique choisi et justification :** pas encore choisi ; le tableau actuel affiche les réservations et revenus par date.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT session_date,
       COUNT(*) AS reservation_count,
       COALESCE(SUM(CASE WHEN status IN ('confirmee', 'terminee')
                         THEN total_amount ELSE 0 END), 0) AS revenue
FROM orders
WHERE deleted_at IS NULL
  AND session_date >= :from_date
  AND session_date <= :to_date
GROUP BY session_date
ORDER BY session_date;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** à vérifier par le binôme en envoyant une requête de profil contenant un champ `role` et en confirmant que le rôle en base ne change pas.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action (bouton désactivé à l'envoi)
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur (page 500 neutre configurée sur le point d’entrée `public/`)
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** à tester et compléter.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages) — intégrée à la maquette et aux styles
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : non mesurée)
- [ ] Affichage correct sur téléphone (règles responsive présentes, essai réel à faire)
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

À compléter après le test par une personne extérieure au binôme.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : à compléter après le prochain commit.**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 1 | Codex | Catalogue produits : lecture par les utilisateurs, création/modification par l’équipe, stock | Syntaxe PHP contrôlée et migration appliquée ; essais navigateur et explication par les deux membres à faire | Code relu, aucun produit ni stock fictif ajouté |
| Étape 3 | Codex | Ajouter la recherche avec délai et le tri/filtre du catalogue produits | Relecture du code ; essai navigateur et vérification avec plusieurs résultats à faire | Paramètres de recherche conservés dans l’adresse ; catégories et colonnes de tri autorisées par liste blanche |
| Étape 4 | Codex | Afficher les erreurs de validation près des champs produit, client, compte et profil | Relecture du code et vérification de syntaxe ; essai volontaire avec données invalides à faire | Le résumé général est conservé ; champs liés avec `aria-invalid`/`aria-describedby` et focus sur le premier champ invalide |
| Étapes 1–2 | Codex | Aide sur les comptes, rôles, fiches clients et réservations horaires | L’utilisateur a confirmé que plusieurs pages s’affichent et a vérifié un refus 403 ; le scénario complet reste à refaire par le binôme | Le projet a gardé les rôles et règles métier demandés ; les tests non rapportés restent à faire |
| Étape 9 | Codex | Refaire la maquette et appliquer le style aux différentes pages | Après correction du chargement CSS, l’utilisateur a confirmé que le style s’affiche ; mesure du contraste et essai mobile non faits | Styles centralisés et page publique synchronisée |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :** Codex a d’abord conclu que la migration 006 résoudrait à elle seule le 500 de connexion. Le 500 persistait dans l’environnement de l’utilisateur ; le test local sur un autre port a ensuite répondu 303 puis 200. Il faut donc vérifier le serveur et le dossier réellement utilisés, pas seulement la base du workspace.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

À rédiger par les deux membres après avoir choisi une notion qu’ils peuvent expliquer avec leurs propres mots.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-11 | À compléter | Catalogue produits, recherche/filtre/tri, erreurs près des champs produit/client/compte/profil, mise à jour de ce suivi | Essais navigateur de la liste, formulaires, droits et filtres ; étendre les erreurs près des champs aux formulaires réservation/admin | Vérification par les deux membres et identifiants ETU à compléter |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 4332) | partie metier backend |
| Membre 2 (ETU ) | partie affichage front |

---

## Bilan du binôme

**Points réussis :** parcours de réservation, rôles, tarifs, prestations et catalogue produits sont présents dans le code ; les essais et explications du binôme restent à consigner.

**Difficultés principales du projet :** le document de niveau 2 décrit des commandes de produits, tandis que StudioFlow organise surtout des réservations de salles ; l’adaptation entre les deux doit être présentée clairement.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** à reformuler avec les mots des deux membres après explication et vérification.

**Points à reprendre avec l'enseignant :** vérifier que l’adaptation « commande de produits » vers « réservation de studio avec prestations » répond aux attentes du niveau 2.
