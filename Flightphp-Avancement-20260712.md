# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) |tokynomenjanahary210-oss |
| ETU 1 (numéro étudiant du membre 1) |4332 |
| Membre 2 (nom, prénom) | andriamalazaonydahmyan-code |
| ETU 2 (numéro étudiant du membre 2) |4138 |
| Contexte choisi (gargote, papeterie, autre) | Autre : salle de studio musical (location de salles et services de studio) |
| Nom du projet | StudioFlow |
| Adresse du dépôt Git | https://github.com/tokynomenjanahary210-oss/studioflow.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | En cours | … |
| 2 | Environnement installé | En cours | … |
| 3 | Premier « Hello » avec Flight | Terminé | 2026-12-07 |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | … |
| 5 | Modèle de données et base SQLite | En cours | … |
| 6 | Première entité de bout en bout (clients) | En cours | … |
| 7 | Authentification et rôles | En cours | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [ ] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [ ] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.4.26)
- [x] Composer installé (version : 2.7.1)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Membre 1 (Ubuntu) : `composer` affiche des avertissements « Deprecation Notice » avec PHP 8.4 (Composer 2.7.1 des dépôts Ubuntu, pas encore adapté à PHP 8.4). Ils sont sans gravité et n'empêchent pas Composer de fonctionner.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé (flightphp/core v3.19.5, via Composer)
- [x] Une première route répond dans le navigateur (`/` et `/bonjour/@nom`, serveur `php -S localhost:8000`)
- [x] Choix de départ : minimal / ~~squelette~~ (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris (`index.php` point d'entrée et routes, `composer.json`/`composer.lock` dépendances, `vendor/` bibliothèques)

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

1. Le navigateur envoie une requête HTTP à `http://localhost:8000/bonjour/Toky` ; le serveur PHP intégré (`php -S`) ne trouve aucun fichier correspondant et la confie à `index.php`.
2. `index.php` charge Flight (`vendor/autoload.php`), et `Flight::start()` compare l'adresse demandée aux routes déclarées avec `Flight::route(...)` ; la route `/bonjour/@nom` correspond et `Toky` est transmis à la fonction.
3. La fonction écrit la réponse (`echo "Bonjour Toky..."`), que Flight renvoie au navigateur qui l'affiche ; si aucune route ne correspond, Flight renvoie une page 404.

---

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées (4 pistes sur l'authentification, l'autorisation et la navigation traitées)

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir l'accueil et la liste des prestations | ✔ | ✔ | ✔ | ✔ |
| S'inscrire comme client | ✔ | ✗ | ✗ | ✗ |
| Se connecter | ✔ | ✔ | ✔ | ✔ |
| Modifier son profil | ✗ | ✔ | ✗ | ✗ |
| Modifier son mot de passe | ✗ | ✔ | ✗ | ✗ |
| Consulter ses propres réservations | ✗ | ✔ | ✗ | ✗ |
| Consulter ses anciennes réservations | ✗ | ✔ | ✗ | ✗ |
| Créer une réservation en ligne | ✗ | ✔ | ✗ | ✗ |
| Créer une réservation présentielle | ✗ | ✗ | ✔ | ✔ |
| Consulter les réservations | ✗ | Les siennes | Toutes | Toutes |
| Modifier ses réservations | ✗ | Les siennes en attente ou confirmées avant le début | Toutes en attente ou confirmées avant le début | Toutes en attente ou confirmées avant le début |
| Négocier une réservation | ✗ | Fonction future | Fonction future | Fonction future |
| Accepter ou refuser une proposition | ✗ | Fonction future | Fonction future | Fonction future |
| Accepter ou refuser une réservation | ✗ | ✗ | ✔ | ✔ |
| Annuler une réservation | ✗ | En attente uniquement | ✔ | ✔ |
| Gérer les clients | ✗ | ✗ | Consultation liée aux réservations | ✔ |
| Gérer les prestations et catégories | ✗ | ✗ | ✗ | ✔ |
| Voir le tableau de bord | ✗ | ✗ | ✗ | ✔ |
| Gérer les comptes et les rôles | ✗ | ✗ | ✗ | Non implémenté |
| Créer les comptes gestionnaires | ✗ | ✗ | ✗ | Non implémenté |



**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment stocker un mot de passe en sécurité ? | Un mot de passe ne se stocke jamais en clair ni chiffré : on stocke son hash, une empreinte à sens unique qui ne permet pas de retrouver le mot de passe même si la base est volée. OWASP recommande Argon2id en premier choix (au minimum 19 MiB de mémoire, 2 itérations, parallélisme 1), puis scrypt, et bcrypt seulement pour les systèmes existants (facteur de travail d'au moins 10, mot de passe limité à 72 octets). Chaque mot de passe reçoit un sel unique et aléatoire : deux utilisateurs ayant le même mot de passe obtiennent des hash différents, et les tables précalculées deviennent inutilisables. Un poivre (pepper) peut s'ajouter en défense supplémentaire. | [OWASP Password Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html) |
| Session ou jeton : quelle différence ? | Avec une session, l'état est gardé côté serveur : le navigateur ne conserve dans un cookie qu'un identifiant, et le serveur peut annuler une session à tout moment. Avec un jeton (JWT), l'état est dans le jeton signé lui-même : le serveur n'a rien à mémoriser, mais un jeton volé reste valable jusqu'à son expiration, donc il faut une durée de vie courte. Le cookie de session demande les attributs `Secure`, `HttpOnly` et `SameSite` (protection contre le CSRF). Pour une application web classique avec pages, la session convient ; le JWT convient surtout aux API et aux systèmes distribués. Choix prévu pour StudioFlow : session (à confirmer). | [Okta, Cookies vs tokens](https://developer.okta.com/blog/2022/02/08/cookies-vs-tokens) |
| Authentification et autorisation : quelle différence ? Où vérifier les droits ? | L'authentification vérifie qui est l'utilisateur (« Qui êtes-vous ? ») et vient toujours en premier ; l'autorisation détermine ce qu'il a le droit de faire (« Que pouvez-vous faire ? »). Quand l'identité n'est pas prouvée, le serveur répond 401 ; quand elle l'est mais que le droit manque, il répond 403. Les droits se vérifient côté serveur, à chaque requête, sur chaque route : masquer un bouton dans l'interface ne protège rien. Pour StudioFlow, chaque route Flight devra contrôler le rôle avant d'agir. | [Auth0, Authentication vs Authorization](https://auth0.com/intro-to-iam/authentication-vs-authorization) ; support de séance « Les besoins fondamentaux d'une application », besoin 2 |
| Que désigne une route ? Comment traiter une adresse inexistante ? | Dans Flight, une route associe un modèle d'adresse (par exemple `/bonjour/@nom`) à une fonction qui produit la réponse ; les routes sont testées dans l'ordre où elles sont déclarées et la première qui correspond est exécutée. Les parties précédées de `@` sont des paramètres transmis à la fonction. Si aucune route ne correspond, Flight renvoie par défaut une page 404 très simple, que l'on peut remplacer par une page personnalisée avec `Flight::map('notFound', ...)`. Pour une adresse de type `/clients/999` dont l'identifiant n'existe pas en base, il faudra aussi renvoyer un 404 depuis la route elle-même. | [Documentation FlightPHP, Routing](https://docs.flightphp.com/learn/routing) |

---

## Étape 5 : Modèle de données et base SQLite

- [ ] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …