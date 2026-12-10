# StudioFlow

StudioFlow est une application PHP de gestion de reservations pour un studio musical.
Elle utilise FlightPHP, SQLite et PDO.

## Fonctionnalites

- Inscription et connexion client.
- Connexion equipe pour les gestionnaires et administrateurs.
- Gestion des fiches clients.
- Consultation des batiments et salles.
- Creation de reservations, verifications de disponibilite et tarifs.
- Gestion des instruments, tarifs et prestations.
- Reservations historiques avec montants conserves.
- Rendus 403, 404 et 500 neutres.

## Prerequis

- PHP 8.2 ou plus recent.
- Extensions PHP : `pdo_sqlite`, `sqlite3`.
- Extensions recommandees : `mbstring`.
- Git.
- Composer via `php composer.phar` ou `composer`.

Pour obtenir Composer sans installation globale, télécharger
`https://getcomposer.org/composer.phar` à la racine du projet puis l’exécuter
avec `php composer.phar install`. Sur Windows, Composer peut aussi être installé
avec l’installeur officiel disponible sur `https://getcomposer.org/download/`.

Sur Windows, verifier les modules avec :

```powershell
php -v
php -m
```

## Installation

```powershell
git clone <adresse-du-depot>
cd studioflow
php composer.phar install
php bin/init_db.php
php -S localhost:8000 -t public
```

Ouvrir `http://localhost:8000`.

Le dossier `public/` doit etre la racine web. Le dossier ne doit pas servir
`database/`, `src/`, `controllers/`, `docs/`, `vendor/` ou `composer.json`.

`php bin/init_db.php` supprime et recree la base locale `database/studioflow.sqlite`.
Ne pas lancer cette commande sur une base contenant des donnees a conserver.

## Comptes de demonstration

Les mots de passe sont definis dans `database/seed.sql`. Ils sont fictifs.

| Role | Adresse e-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@studioflow.test` | `motdepasse123` |
| Gestionnaire | `gestionnaire@studioflow.test` | `motdepasse123` |
| Utilisateur client | `employe@studioflow.test` | `motdepasse123` |

Seuls les roles `utilisateur`, `gestionnaire` et `administrateur` sont admis.

Les comptes de démonstration sont considérés comme vérifiés. Après une
inscription, un nouveau compte reçoit un lien de vérification simulé dans
`storage/mails.log`. Ce fichier ne doit pas être publié sur le serveur web.

L'administrateur peut gérer les rôles depuis `/admin/roles` et consulter
les actions sensibles depuis `/admin/journal`. Un changement de rôle est
relé en base à chaque requête, même pour une session déjà ouverte.

Pour tester la réinitialisation du mot de passe, ouvrir
`/mot-de-passe-oublie`, puis copier depuis `storage/mails.log` le lien vers
`/reinitialiser`. L'adresse de base des liens peut être modifiée avec la
variable d'environnement `STUDIOFLOW_BASE_URL` (par défaut
`http://localhost:8000`).

## Structure

- `public/` : point d'entree HTTP et ressources publiques.
- `controllers/` : traitement des routes.
- `views/` : vues HTML.
- `assets/` : sources CSS/JavaScript.
- `database/` : schema, seed, migrations et base locale.
- `src/Database.php` : connexion PDO SQLite unique.
- `bin/init_db.php` : recreation locale de la base.
- `docs/` : documentation metier et maquettes.
- `vendor/` : dependances Composer locales.

## Creer une migration

1. Choisir le prochain numero disponible, par exemple `006_nom.sql`.
2. Ajouter une entree dans `schema_migrations`.
3. Tester sur une copie de base existante.
4. Tester sur une base reconstruite avec `php bin/init_db.php`.
5. Ne pas modifier les anciennes migrations une fois appliquees.

## Git

- Une branche par fonctionnalite.
- Commits atomiques avec un message explicite.
- Avant une fusion, synchroniser la branche distante et relire la difference.
- Ne pas committer `vendor/`, `composer.phar`, `.env`, les fichiers SQLite locaux
  ou leurs fichiers temporaires.
- Ne pas publier les secrets et ne pas ecraser une base contenant des donnees.

## Depannage

- `php` ou `composer` non reconnu : utiliser `php composer.phar install`.
- Erreur `could not find driver` : activer `pdo_sqlite` et `sqlite3`.
- Base absente : lancer `php bin/init_db.php`.
- Page blanche ou 500 : consulter le journal PHP du serveur, jamais les traces dans le navigateur.
- CSS ou JavaScript absent : lancer avec `php -S localhost:8000 -t public`.
