# Documentation détaillée des dossiers `app`, `database`, `public` et `resources` — Projet CineForAll

Ce document explique, de façon simple et structurée, le rôle de **chaque dossier et chaque fichier** dans les 4 répertoires principaux du projet Laravel **CineForAll**.

---

## Vue d'ensemble : comment les 4 dossiers travaillent ensemble

Quand un visiteur ouvre une page (par exemple `/cinemas`), voici le chemin exact suivi par Laravel :

```mermaid
flowchart LR
    A["Navigateur"] --> B["public/index.php\n(Point d'entrée)"]
    B --> C["routes/web.php\n(Choisit la méthode)"]
    C --> D["app/Http/Controllers/PageController.php\n(Orchestre la page)"]
    D --> E["app/DAO/\n(Requêtes SQL / filtres)"]
    E --> F["app/Models/ + database/\n(Tables MySQL)"]
    D --> G["resources/views/\n(Génère le HTML Blade)"]
    G --> H["public/css, public/js, public/IMG\n(Style, scripts, affiches)"]
    H --> A
```

En résumé :
- **`public/`** : le point d'entrée web et tous les fichiers statiques servis directement au navigateur (CSS, JS, images/affiches).
- **`app/`** : le cerveau PHP (Contrôleur, DAO pour les requêtes, Modèles Eloquent).
- **`database/`** : la construction des tables (migrations), les données sources (`data/`) et les scripts de remplissage automatique (`seeders/`).
- **`resources/`** : les modèles de pages HTML/Blade (`views/`) qui affichent les données à l'utilisateur.

---

## 1. Le dossier `app/` (Le code PHP métier)

Le dossier `app/` contient toute la logique serveur du site, organisée en **3 couches** : **Contrôleur → DAO → Modèles**.

### 1.1 `app/Http/Controllers/` — Les contrôleurs
Un contrôleur reçoit la requête HTTP (URL, paramètres GET/POST), appelle les DAO pour récupérer ou modifier les données, puis renvoie une vue Blade (ou une redirection).

| Fichier | Rôle |
| --- | --- |
| `Controller.php` | Classe de base abstraite fournie par Laravel dont héritent tous les contrôleurs. |
| `PageController.php` | **Contrôleur principal de tout le site.** Il reçoit les 7 DAO par injection de dépendances dans son constructeur et gère 4 grandes zones : |

Détail des méthodes de `PageController.php` :
- **Pages publiques** :
  - `accueil()` : charge les films publiés, les 3 cinémas phares, les villes principales et le nombre total de cinémas.
  - `catalogue()` : recherche, filtre (genre, nationalité, restriction, langue, tri) et pagine les films (12 par page).
  - `cinemas()` : recherche, filtre par **région**, accessibilité **PMR**, tri et pagine les cinémas (24 par page).
  - `seances()` : affiche la programmation (horaires, salles, versions VF/VOSTFR) d'un cinéma donné.
  - `film()` : affiche la fiche complète d'un film (synopsis, réalisateur, acteurs, séances, avis et note moyenne).
  - `ajouterAvis()` : valide et enregistre un nouvel avis spectateur (note de 1 à 5 + commentaire).
  - `offres()` : affiche la grille des tarifs et offres disponibles.
- **Parcours de réservation** :
  - `reservation()` : affiche la séance choisie et les tarifs pour sélectionner le nombre de places.
  - `commandeRecap()` : enregistre la sélection en session et affiche le récapitulatif + choix du paiement.
  - `confirmation()` : enregistre la réservation en base, décrémente les places disponibles et affiche le billet confirmé.
- **Compte & Authentification** :
  - `connexion()` / `traiterConnexion()` : affiche le formulaire et vérifie l'email + mot de passe.
  - `inscription()` / `traiterInscription()` : crée un nouveau compte client (avec mot de passe hashé).
  - `deconnexion()` : vide la session et redirige vers l'accueil.
  - `compte()` : affiche les infos du client connecté et l'historique de ses réservations.
- **Administration (`/admin/...`)** :
  - `adminFilms()`, `adminFilmForm()`, `adminFilmStore()`, `adminFilmUpdate()`, `adminFilmDelete()` : liste, ajout (avec upload d'affiche dans `public/IMG/affiche film/`), modification et suppression des films.
  - `adminCinemas()`, `adminCinemaForm()`, `adminCinemaStore()`, `adminCinemaUpdate()`, `adminCinemaDelete()` : liste (avec filtre par région et statut), ajout, modification (y compris les salles) et suppression des cinémas.
- **Méthodes privées d'aide** : `formatFilmCard()`, `formatCinemaCard()`, `formatJours()`, `formatDateFr()`, `buildCommandeFromSession()`, `parseDurationInput()`.

---

### 1.2 `app/DAO/` — Les objets d'accès aux données (Data Access Objects)
Un **DAO** isole toutes les requêtes vers la base de données. Le contrôleur ne fait jamais de SQL directement : il demande au DAO correspondant.

| Fichier | Table(s) gérée(s) | Rôle principal |
| --- | --- | --- |
| `FilmDAO.php` | `film`, `realisateur`, `acteur`, tables pivots | Recherche, filtres multiples, pagination, détails complets d'un film, listes d'options de filtres, et CRUD admin (création/modification/suppression avec liaison des acteurs et réalisateurs). |
| `CinemaDAO.php` | `cinema`, `salle` | Cinémas phares, recherche et pagination, **filtre par région** (via les codes postaux des départements de la région), filtre PMR, calcul dynamique des compteurs par région (`getRegionsAvecCompteur()`), villes principales et CRUD admin avec gestion des salles en transaction SQL. |
| `SeanceDAO.php` | `seance` | Récupère les séances par cinéma ou par film (avec filtres date/version), les dates disponibles et le détail d'une séance avec son film et sa salle. |
| `OffreDAO.php` | `offre` | Récupère la liste des offres tarifaires (Plein tarif, Étudiant, Moins de 14 ans, etc.) et recherche par identifiant. |
| `ReservationDAO.php` | `reservation`, `seance` | Crée une réservation dans une **transaction SQL** en verrouillant la séance (`lockForUpdate()`), vérifie qu'il reste assez de places, décrémente `nbr_places_disponibles` et génère une référence unique (`RES-2026-XXXX`). Liste aussi les réservations d'un compte. |
| `AvisDAO.php` | `avisnote` | Récupère les avis d'un film (triés du plus récent au plus ancien) et enregistre un nouvel avis spectateur. |
| `CompteDAO.php` | `compte`, `admin` | Authentification (vérification du mot de passe bcrypt), inscription d'un nouveau client, vérification du statut administrateur (`isAdmin()`), recherche par ID ou compte par défaut. |

---

### 1.3 `app/Models/` — Les modèles Eloquent
Chaque modèle représente **une table de la base de données** et définit ses colonnes autorisées (`$fillable`), ses conversions de types (`casts()`), ses **relations** (`hasMany`, `belongsTo`, `belongsToMany`) et ses petites méthodes d'affichage.

| Fichier | Table SQL | Relations & méthodes utiles |
| --- | --- | --- |
| `Film.php` | `film` | Relations `realisateurs()`, `acteurs()`, `seances()`, `avis()`. Méthodes : `dureeFormatee()` (ex: `2h36`), `afficheUrl()` (retrouve automatiquement l'image dans `public/IMG/affiche film/` même si le nom diffère légèrement), `couleursAffiche()` (dégradé de secours si aucune image). |
| `Cinema.php` | `cinema` | Relations `salles()`, `seances()`. Méthodes : `departementCode()`, `departementLabel()` (ex: `Rhône · 69`), `regionsDepartements()` (table de correspondance des régions françaises), `regionNom()` (ex: `Auvergne-Rhône-Alpes`), `horairesFormates()`. |
| `Salle.php` | `salle` | Relations `cinema()` (appartient à un cinéma) et `seances()` (accueille plusieurs séances). |
| `Seance.php` | `seance` | Relations `film()`, `salle()`, `admin()`, `reservations()`. |
| `Offre.php` | `offre` | Relation `reservations()`. Représente un tarif (`tarif` en décimal). |
| `Reservation.php` | `reservation` | Relations `compte()`, `seance()`, `offre()`. |
| `AvisNote.php` | `avisnote` | Relations `film()`, `compte()`. |
| `Compte.php` | `compte` | Relations `admin()`, `reservations()`, `avis()`. Méthodes : `initiales()`, `nomCourt()`. |
| `Admin.php` | `admin` | Relation `compte()` et `seances()`. Identifie les comptes ayant accès à l'administration. |
| `Acteur.php` | `acteur` | Relation `films()` (N-N via `film_acteur`). Méthodes : `nomComplet()`, `initiales()`. |
| `Realisateur.php` | `realisateur` | Relation `films()` (N-N via `film_realisateur`). Méthodes : `nomComplet()`, `initiales()`. |
| `User.php` | `users` | Modèle utilisateur par défaut fourni par Laravel (non utilisé par le site CineForAll qui utilise `Compte`). |

---

### 1.4 `app/Providers/` — Les fournisseurs de services
| Fichier | Rôle |
| --- | --- |
| `AppServiceProvider.php` | Point de configuration au démarrage de Laravel (enregistrement de services globaux, règles partagées, etc.). |

---

## 2. Le dossier `database/` (Structure et données SQL)

Tout ce qui permet de **créer et remplir automatiquement la base de données** avec une seule commande : `php artisan migrate` ou `php artisan migrate:fresh`.

### 2.1 `database/migrations/` — La construction des tables
Les migrations sont exécutées dans l'ordre chronologique de leur nom de fichier.

| Fichier | Rôle |
| --- | --- |
| `0001_01_01_000000_create_users_table.php` | Tables techniques Laravel par défaut (`users`, `password_reset_tokens`, `sessions`). |
| `0001_01_01_000001_create_cache_table.php` | Tables techniques Laravel pour le cache (`cache`, `cache_locks`). |
| `0001_01_01_000002_create_jobs_table.php` | Tables techniques Laravel pour les files d'attente (`jobs`, `job_batches`, `failed_jobs`). |
| `2026_11_17_221529_create_films_table.php` | Ancienne migration initiale (remplacée et nettoyée ensuite par la migration de normalisation). |
| `2026_11_19_081206_create_cinema_catalog_tables.php` | Ancienne migration intermédiaire (remplacée et nettoyée ensuite par la migration de normalisation). |
| `2026_12_03_000000_rebuild_cineforall_schema.php` | **Migration principale du schéma CineForAll.** Supprime les anciennes tables redondantes et crée les **13 tables normalisées** (`cinema`, `salle`, `compte`, `admin`, `film`, `realisateur`, `acteur`, `film_realisateur`, `film_acteur`, `offre`, `seance`, `reservation`, `avisnote`) avec leurs clés primaires, clés étrangères et index. |
| `2026_12_10_000000_seed_cineforall_initial_data.php` | **Migration de peuplement automatique.** Lance automatiquement `DonneSeeder`, `AjoutFilmsSeeder` et `CinemaFranceSeeder` lors d'un `php artisan migrate` / `migrate:fresh` (se désactive automatiquement pendant les tests PHPUnit). |

### 2.2 `database/data/` — Les fichiers sources de données
Ces fichiers sont embarqués directement dans le projet pour ne dépendre d'aucun import SQL externe :

| Fichier | Contenu |
| --- | --- |
| `donne.sql` | Données de base CineForAll : 12 cinémas Rhône-Alpes, 16 salles, 10 comptes clients, 3 admins, 10 films, 10 réalisateurs, 13 acteurs, 10 offres, 10 séances, 10 réservations et 10 avis. |
| `ajout_100_films.sql` | Catalogue étendu des films (`flm-0011` à `flm-0090`), réalisateurs, acteurs et leurs tables de liaison. |
| `cinemas_france.tsv` | Fichier tabulé contenant les 2 060 cinémas français (nom, ville, rue, code postal, nombre de salles, horaires, accessibilité). |

### 2.3 `database/seeders/` — Les scripts de remplissage
Les seeders lisent les fichiers de `database/data/` et insèrent les données proprement (sans doublon grâce à `upsert` / `insertOrIgnore`).

| Fichier | Rôle |
| --- | --- |
| `DatabaseSeeder.php` | Seeder chef d'orchestre qui appelle successivement `DonneSeeder`, `AjoutFilmsSeeder` et `CinemaFranceSeeder`. |
| `DonneSeeder.php` | Parse `database/data/donne.sql`, convertit les durées (`2h36` → `156`) et les tarifs (`11.50 €` → `11.50`), hashe les mots de passe (`password` pour les clients, `admin123` pour les admins) et insère toutes les données de base. |
| `AjoutFilmsSeeder.php` | Parse `database/data/ajout_100_films.sql` et insère par lots les réalisateurs, acteurs, films et leurs liaisons (compatible MySQL et SQLite). |
| `CinemaFranceSeeder.php` | Lit `database/data/cinemas_france.tsv` ligne par ligne et insère par lots de 250 les 2 060 cinémas français + une `Salle 1` par cinéma. |
| `CinemaCatalogSeeder.php` | Ancien seeder conservé pour compatibilité éventuelle. |

### 2.4 `database/factories/` — Les fabriques pour les tests
| Fichier | Rôle |
| --- | --- |
| `FilmFactory.php` | Génère de faux films aléatoires pour les tests automatisés. |
| `UserFactory.php` | Génère de faux utilisateurs Laravel pour les tests. |

---

## 3. Le dossier `public/` (Les fichiers accessibles par le navigateur)

C'est le **seul dossier** exposé sur le web. Tout ce qui est dedans est accessible directement via son URL (ex: `/css/global.css`, `/IMG/logo.jpeg`).

### 3.1 Fichiers à la racine de `public/`
| Fichier | Rôle |
| --- | --- |
| `index.php` | **Point d'entrée unique de Laravel.** Toutes les requêtes web arrivent ici, démarrent le framework et sont routées vers `routes/web.php`. |
| `.htaccess` | Règles Apache (WAMP) qui redirigent toutes les URLs propres (`/films`, `/cinemas`…) vers `index.php`. |
| `favicon.ico` | Petite icône affichée dans l'onglet du navigateur. |
| `robots.txt` | Indique aux moteurs de recherche quelles pages indexer. |

### 3.2 `public/css/` — Les feuilles de style
Le CSS est découpé proprement : un fichier global + un fichier spécifique par page.

| Fichier | Page(s) concernée(s) |
| --- | --- |
| `global.css` | Styles communs à tout le site (couleurs, typographie, boutons, en-tête, pied de page, grilles, cartes, formulaires, responsive). |
| `accueil.css` | Mise en page de la page d'accueil (bannière héro, recherche rapide, films à l'affiche, cinémas phares). |
| `catalogue.css` | Page catalogue des films (barre de filtres, grille d'affiches, pagination). |
| `cinemas.css` | Page annuaire des cinémas (filtres par région/PMR, puces cliquables, grille de cartes cinémas). |
| `seances.css` | Page programmation d'un cinéma (sélecteur de cinéma, bande de jours, horaires par film et par version). |
| `film.css` | Page détail d'un film (en-tête avec affiche, synopsis, casting réalisateur/acteurs, séances, avis spectateurs). |
| `offres.css` | Page des offres et tarifs. |
| `reservation.css` | Tunnel de réservation (barre d'étapes, sélection des places, récapitulatif commande, confirmation). |
| `connexion.css` | Pages de connexion et d'inscription. |
| `compte.css` | Espace personnel client (profil + historique des réservations). |
| `admin.css` | Interface d'administration (tableaux de gestion des films et cinémas, formulaires CRUD). |

### 3.3 `public/js/` — Les scripts JavaScript côté client
| Fichier | Rôle |
| --- | --- |
| `reservation.js` | Gère les boutons `+` / `-` de sélection du nombre de places sur la page de réservation et recalcule en temps réel le nombre total de places et le montant à payer avant l'envoi du formulaire. |

### 3.4 `public/IMG/` — Les images du site
| Élément | Rôle |
| --- | --- |
| `public/IMG/logo.jpeg` | Logo CineForAll affiché dans la barre de navigation et le pied de page. |
| `public/IMG/affiche film/` | Contient les **~90 affiches de films** (`.jpg`, `.jpeg`, `.webp`). La méthode `Film::afficheUrl()` fait automatiquement le lien entre chaque film en base et son image dans ce dossier. Les nouvelles affiches uploadées depuis l'administration sont aussi enregistrées ici. |

---

## 4. Le dossier `resources/` (Les vues Blade et sources front-end)

Le dossier `resources/` contient tous les templates **Blade** (`.blade.php`) qui fabriquent le HTML dynamique envoyé au navigateur.

### 4.1 `resources/views/layouts/` — Les gabarits principaux
Un layout définit la structure HTML globale (`<html>`, `<head>`, CSS, header, footer) dans laquelle chaque page vient injecter son `@section('contenu')`.

| Fichier | Rôle |
| --- | --- |
| `app.blade.php` | Gabarit principal utilisé par presque tout le site (charge `global.css`, le `header`, le contenu de la page et le `footer`). |
| `auth.blade.php` | Gabarit épuré dédié aux pages d'authentification (`connexion` et `inscription`). |

### 4.2 `resources/views/partials/` — Les composants réutilisables
Des petits blocs HTML inclus dans plusieurs pages grâce à `@include('partials.xxx')` pour éviter de dupliquer le code.

| Fichier | Rôle |
| --- | --- |
| `header.blade.php` | Barre de navigation supérieure (logo, liens Films / Cinémas / Séances / Offres, bouton Connexion ou Espace client / Admin). |
| `footer.blade.php` | Pied de page du site (liens utiles, mentions légales, coordonnées). |
| `carte-film.blade.php` | Carte visuelle d'un film (affiche, titre, genre, durée, restriction, lien vers la fiche film). Utilisée sur l'accueil et le catalogue. |
| `carte-cinema.blade.php` | Carte visuelle d'un cinéma (étiquette département, nom, adresse, horaires, nombre de salles, accessibilité PMR, bouton « Voir la programmation »). |
| `etapes.blade.php` | Fil de progression du tunnel de réservation (1. Places → 2. Paiement → 3. Confirmation). |

### 4.3 `resources/views/` — Les pages publiques et client
| Fichier | URL | Rôle |
| --- | --- | --- |
| `accueil.blade.php` | `/` | Page d'accueil : recherche rapide, films à l'affiche et 3 cinémas mis en avant. |
| `catalogue.blade.php` | `/films` | Liste complète des films avec recherche, filtres (genre, nationalité, restriction, langue, tri) et pagination. |
| `film.blade.php` | `/films/{id}` | Fiche détaillée d'un film : affiche, synopsis, réalisateur, acteurs, séances filtrables par cinéma/date, avis et formulaire pour poster un avis. |
| `cinemas.blade.php` | `/cinemas` | Annuaire des cinémas avec recherche, **filtre par région** (liste déroulante + puces cliquables), filtre PMR, tri et pagination. |
| `seances.blade.php` | `/seances` et `/cinemas/{id}` | Programmation d'un cinéma : choix du cinéma, choix du jour, filtre VF/VOSTFR et horaires cliquables vers la réservation. |
| `offres.blade.php` | `/offres` | Présentation des différents tarifs et conditions. |
| `reservation.blade.php` | `/reservation/{id}` | Étape 1 : choix du nombre de places par tarif pour une séance donnée. |
| `commande.blade.php` | `/commande` | Étape 2 : récapitulatif de la commande et choix du moyen de paiement (Carte bancaire, PayPal, Apple Pay). |
| `confirmation.blade.php` | `/confirmation` | Étape 3 : confirmation de la réservation avec sa référence officielle. |
| `connexion.blade.php` | `/connexion` | Formulaire de connexion (client ou administrateur). |
| `inscription.blade.php` | `/inscription` | Formulaire de création d'un nouveau compte client. |
| `compte.blade.php` | `/compte` | Espace personnel : informations du profil et historique des réservations (à venir et passées). |
| `welcome.blade.php` | *(inutilisée)* | Page d'accueil par défaut générée à l'installation de Laravel. |

### 4.4 `resources/views/admin/` — Les pages d'administration
| Fichier | URL | Rôle |
| --- | --- | --- |
| `admin/films.blade.php` | `/admin/films` | Tableau de gestion des films (recherche, filtre genre/statut, boutons Modifier / Supprimer / Nouveau film). |
| `admin/film-form.blade.php` | `/admin/films/creer` et `/admin/films/{id}/modifier` | Formulaire complet d'ajout ou de modification d'un film (avec upload de l'affiche). |
| `admin/cinemas.blade.php` | `/admin/cinemas` | Tableau de gestion des cinémas (recherche, **filtre par région**, filtre ouvert/fermé, pagination, boutons Modifier / Supprimer). |
| `admin/cinema-form.blade.php` | `/admin/cinemas/creer` et `/admin/cinemas/{id}/modifier` | Formulaire d'ajout ou de modification d'un cinéma et de la capacité de ses salles. |

### 4.5 `resources/css/` et `resources/js/` — Les fichiers sources Vite
| Fichier | Rôle |
| --- | --- |
| `resources/css/app.css` | Fichier CSS source par défaut de Laravel / Vite (le site CineForAll utilise principalement les feuilles dédiées dans `public/css/`). |
| `resources/js/app.js` | Fichier JavaScript source par défaut de Laravel / Vite. |
