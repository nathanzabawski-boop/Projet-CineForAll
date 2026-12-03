# Documentation Technique — Projet CineForAll (Laravel)

Ce document présente l'architecture complète, les choix techniques, les corrections de la base de données, la couche **DAO**, les **Modèles Eloquent**, les **Seeders dynamiques**, les **Routes** et les **Vues Blade** du projet **CineForAll**.

---

## 1. Vue d'ensemble de l'architecture (MVC + DAO)

Le projet repose sur **Laravel 13 (PHP 8.5)** avec une séparation claire en couches adaptée aux bonnes pratiques BTS SIO (SLAM) :

```text
Navigateur (Blade + CSS/JS)
        │
        ▼
  routes/web.php             ── Définition des URLs publiques, réservation, compte & admin
        │
        ▼
  app/Http/Controllers/      ── PageController (orchestration, validation, session, vues)
        │
        ▼
  app/DAO/                   ── Couche d'accès aux données (FilmDAO, CinemaDAO, SeanceDAO, ...)
        │
        ▼
  app/Models/                ── Modèles Eloquent (relations, casting, helpers métiers)
        │
        ▼
  Base de données MySQL      ── _p2027_2sio_projet_cineforall_wfa (schéma normalisé)
```

### Pourquoi ajouter une couche DAO en plus des Modèles Eloquent ?
- **Séparation des responsabilités** : le contrôleur `PageController` ne contient aucune requête SQL ni aucun tableau statique ; il appelle uniquement des méthodes métier explicites (`$this->filmDAO->searchAndPaginate(...)`, `$this->cinemaDAO->create(...)`, `$this->reservationDAO->createReservation(...)`).
- **Réutilisabilité** : les mêmes requêtes (filtrage, pagination, décrémentation atomique des places, synchronisation des salles) peuvent être appelées depuis le site web, un panneau d'administration ou une future API.
- **Maintenabilité & testabilité** : chaque DAO est injecté dans le contrôleur par **injection de dépendances** (constructeur PHP 8).

---

## 2. Corrections apportées à la base de données

L'audit du schéma existant et des fichiers sources (`Donne.txt` et `Cinema en france.txt`) a mis en évidence plusieurs anomalies, toutes corrigées dans la migration `database/migrations/2026_12_03_000000_rebuild_cineforall_schema.php` :

| Problème initial | Correction appliquée |
| --- | --- |
| Table doublon `films` (en anglais) cohabitant avec `film` | Suppression de `films` et unification sur `film`. |
| Colonnes accentuées ou avec fautes d'orthographe (`ouvert_fermé`, `accesibilité`, `durée`, `nationalité`, `actualités`) | Normalisation ASCII propre : `ouvert_ferme`, `accessibilite`, `duree`, `nationalite`, `actualites`. |
| 9 tables de jointure redondantes pour des relations **1-N** (`CINEMA_SALLE`, `SEANCE_FILM`, `SEANCE_SALLE`, `SEANCE_ADMIN`, `RESERVATION_*`, `AVISNOTE_*`) | Remplacement par des clés étrangères directes (`salle.id_cinema`, `seance.id_film`, `seance.id_salle`, `reservation.id_compte`, etc.) avec contraintes `ON DELETE CASCADE / RESTRICT / SET NULL`. Conservation des vraies tables pivots **N-N** : `film_realisateur` et `film_acteur`. |
| Incompatibilité des clés primaires (`INT` dans l'ancienne migration vs `cin-0001` dans `Donne.txt` et `35`/`720551` dans `Cinema en france.txt`) | Clés primaires `VARCHAR(36)` permettant de stocker sans collision les identifiants `Donne.txt` (`cin-0001`) et les identifiants CNC (`311`, `720551`…). |
| Prix (`OFFRE.tarif`) stocké en texte `'11.50 €'` et durées (`FILM.durée`) en texte `'2h36'` | Typage numérique : `tarif` en `DECIMAL(6,2)` (calculs fiables) et `duree` en `UNSIGNED SMALLINT` (minutes, formatées en `2h36` par `Film::dureeFormatee()`). |
| Statut `ouvert_ferme` en texte `'Ouvert'` dans `Cinema en france.txt` vs `TINYINT(1)` dans `Donne.txt` | Conversion automatique en booléen (`boolean`) lors de l'import. |
| Absence d'index sur les colonnes de recherche | Ajout d'index sur `nom_cinema`, `ville_cinema`, `code_postal`, `titre_film`, `genre`, `date_sortie`, `date_seance`. |

### Schéma relationnel final (13 tables métier)
- **`cinema`** (`id_cinema` PK, `nom_cinema`, `ville_cinema`, `rue_cinema`, `nombre_salles`, `heure_ouverture`, `heure_fermeture`, `ouvert_ferme`, `code_postal`, `presentation_cinema`, `tel_cinema`, `accessibilite`)
- **`salle`** (`id_salle` PK, `id_cinema` FK → `cinema`, `numero_salle`, `nbr_places`, contrainte unique `(id_cinema, numero_salle)`)
- **`compte`** (`id_compte` PK, `mail_compte` UNIQUE, `mdp_compte`, `nom_client`, `pre_client`, `adresse_client`, `ville_client`, `cp_client`, `portable_client`, `date_naissance_client`, `actualites`)
- **`admin`** (`id_admin` PK/FK → `compte`, `nom_admin`, `pre_admin`, `mail_admin`, `portable_admin`, `identifiant_admin` UNIQUE, `mdp_admin`)
- **`film`** (`id_film` PK, `titre_film`, `affiche_film`, `date_sortie`, `synopsis`, `genre`, `duree`, `nationalite`, `restriction`, `langue_film`, `publie`)
- **`realisateur`** (`id_real` PK, `nom_real`, `pre_real`, `date_naissance_real`, `presentation_real`, `prochaine_sortie_real`)
- **`acteur`** (`id_acteur` PK, `nom_acteur`, `pre_acteur`, `pays_acteur`, `presentation_acteur`)
- **`film_realisateur`** (`id_film` FK, `id_real` FK) — pivot N-N
- **`film_acteur`** (`id_film` FK, `id_acteur` FK) — pivot N-N
- **`offre`** (`id_offre` PK, `libelle_offre`, `condition_offre`, `tarif`)
- **`seance`** (`id_seance` PK, `id_film` FK, `id_salle` FK, `id_admin` FK nullable, `date_seance`, `heure_seance`, `duree_seance`, `version`, `nbr_places_disponibles`)
- **`reservation`** (`id_reservation` PK, `reference_reservation` UNIQUE, `id_compte` FK, `id_seance` FK, `id_offre` FK, `date_reservation`, `nbr_places_reservation`, `statut`, `moyen_paiement`)
- **`avisnote`** (`id_avis` PK, `id_film` FK, `id_compte` FK, `note_spectateur`, `avis_spectateur`, `date_avis`)

---

## 3. Seeders dynamiques (`database/seeders/`)

Les données ne sont plus copiées en dur : elles sont **lues et normalisées dynamiquement** depuis les deux fichiers sources placés à la racine du projet.

1. **`DonneSeeder.php`** :
   - Parse dynamiquement les instructions `INSERT INTO` de `Donne.txt`.
   - Résout automatiquement les anciennes tables de jointure (`CINEMA_SALLE`, `SEANCE_FILM`, `RESERVATION_COMPTE`, etc.) vers les clés étrangères normalisées.
   - Convertit les durées (`2h36` → `156`), les tarifs (`11.50 €` → `11.50`) et hache les mots de passe en **bcrypt** (`password` pour les clients, `admin123` pour les administrateurs) afin que l'authentification réelle fonctionne immédiatement.
   - Utilise `upsert()` / `insertOrIgnore()` : le seeder est **idempotent** (peut être relancé sans erreur de doublon).

2. **`CinemaFranceSeeder.php`** :
   - Lit `Cinema en france.txt` (fichier TSV UTF-8 de **2 060 cinémas français**) en streaming ligne par ligne.
   - Insère les cinémas et leur salle principale (`sal-fr-{id}`) par **lots de 250 lignes** via `DB::table(...)->upsert(...)` (~0,5 seconde pour l'ensemble du territoire national).
   - Résultat total en base : **2 072 cinémas** (les 12 CineForAll Rhône-Alpes + les 2 060 cinémas français).

3. **`DatabaseSeeder.php`** :
   - Orchestre l'exécution dans l'ordre : `DonneSeeder` puis `CinemaFranceSeeder`.

---

## 4. Couche Modèles (`app/Models/`) et DAO (`app/DAO/`)

### Modèles Eloquent (`app/Models/`)
- `Film`, `Cinema`, `Salle`, `Seance`, `Offre`, `Reservation`, `AvisNote`, `Compte`, `Admin`, `Realisateur`, `Acteur`.
- Tous déclarent explicitement `$table`, `$primaryKey`, `$incrementing = false`, `$keyType = 'string'`, `$timestamps = false`, leurs relations Eloquent (`belongsTo`, `hasMany`, `belongsToMany`, `hasManyThrough`) et des méthodes utilitaires (`Film::dureeFormatee()`, `Cinema::departementLabel()`, `Compte::initiales()`).

### Classes DAO (`app/DAO/`)
- **`FilmDAO`** : `findAllPublished()`, `findAllForAdmin()`, `searchAndPaginate()` (recherche plein texte sur titre, synopsis, genre, réalisateurs et acteurs + filtres + tri + pagination), `findByIdWithDetails()`, `getFilterOptions()`, `create()`, `update()`, `delete()`.
- **`CinemaDAO`** : `findFeatured()`, `findNetworkCinemas()`, `searchAndPaginate()` (recherche sur nom, ville, code postal, rue, département, accessibilité PMR, tri et pagination sur les 2 072 cinémas), `getTopDepartements()`, `getVillesPrincipales()`, `create()`, `update()` (avec synchronisation des salles), `delete()`.
- **`SeanceDAO`** : `findByIdWithDetails()`, `findByCinema()`, `findByFilm()`, `getDatesDisponibles()`, `decrementPlaces()` (décrémentation atomique protégée contre le surbooking).
- **`OffreDAO`** : `findAll()`, `findById()`.
- **`ReservationDAO`** : `findByCompte()`, `createReservation()` (exécutée dans une transaction SQL : décrémente `nbr_places_disponibles` et enregistre la réservation avec une référence unique `RES-YYYY-XXXXXX`).
- **`AvisDAO`** : `findByFilm()`, `create()`.
- **`CompteDAO`** : `findById()`, `findByEmail()`, `findDefaultCompte()`, `authenticate()`, `register()`, `isAdmin()`.

---

## 5. Contrôleur et Routes (`routes/web.php` & `PageController.php`)

Toutes les pages du site sont désormais **100 % dynamiques** :

- **Accueil (`GET /`)** : affiche le nombre total de cinémas en base, les villes principales, les films à l'affiche et les cinémas mis en avant.
- **Catalogue (`GET /films`)** : recherche, filtres dynamiques (genre, nationalité, restriction, langue, tri) et pagination.
- **Fiche film (`GET /films/{id}` + `POST /films/{id}/avis`)** : affiche réalisateur, acteurs, séances filtrables par cinéma/date, note moyenne réelle et formulaire pour publier un avis.
- **Cinémas (`GET /cinemas`)** : recherche sur les 2 072 cinémas, filtre départemental et PMR, tri et pagination.
- **Séances (`GET /seances` & `GET /cinemas/{id}`)** : sélecteur de cinéma, filtre par date et version (`VF` / `VOSTFR`), affichage des places restantes.
- **Offres (`GET /offres`)** : tarifs dynamiques issus de la table `offre`.
- **Tunnel de réservation (`GET /reservation/{id}` → `POST /commande` → `POST /confirmation`)** : sélection des tarifs, calcul du total, enregistrement en base via `ReservationDAO` et décrémentation des places.
- **Authentification & Compte (`GET/POST /connexion`, `GET/POST /inscription`, `POST /deconnexion`, `GET /compte`)** : connexion/inscription réelle dans la table `compte` et historique des réservations.
- **Administration (`/admin/films/*`, `/admin/cinemas/*`)** : CRUD complet (création, recherche, modification, suppression) sur les films et les cinémas/salles.

---

## 6. Commandes utiles pour exécuter le projet

```powershell
# 1. Reconstruire la base de données et importer Donne.txt + Cinema en france.txt
php artisan migrate:fresh --seed

# 2. Lancer les tests automatisés (SQLite en mémoire)
php artisan test --compact

# 3. Démarrer le serveur local Laravel
php artisan serve
```

### Comptes de démonstration pré-remplis
- **Client** : `lea.dupont@email.fr` / mot de passe : `password`
- **Administrateur** : `admin.maxime@cineforall.fr` / mot de passe : `admin123`
