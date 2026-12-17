<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// ---------- Pages publiques ----------
Route::get('/', [PageController::class, 'accueil'])->name('accueil');
Route::get('/films', [PageController::class, 'catalogue'])->name('catalogue');
Route::get('/films/{id}', [PageController::class, 'film'])->name('film');
Route::post('/films/{id}/avis', [PageController::class, 'ajouterAvis'])->name('film.avis');
Route::get('/cinemas', [PageController::class, 'cinemas'])->name('cinemas');
Route::get('/cinemas/{id}', [PageController::class, 'seances'])->name('cinema.seances');
Route::get('/seances', [PageController::class, 'seances'])->name('seances');
Route::get('/offres', [PageController::class, 'offres'])->name('offres');

// ---------- Réservation ----------
Route::get('/reservation/{id}', [PageController::class, 'reservation'])->name('reservation');
Route::match(['get', 'post'], '/commande', [PageController::class, 'commandeRecap'])->name('commande');
Route::match(['get', 'post'], '/confirmation', [PageController::class, 'confirmation'])->name('confirmation');

// ---------- Compte & Authentification ----------
Route::get('/connexion', [PageController::class, 'connexion'])->name('connexion');
Route::post('/connexion', [PageController::class, 'traiterConnexion'])->name('connexion.submit');
Route::get('/inscription', [PageController::class, 'inscription'])->name('inscription');
Route::post('/inscription', [PageController::class, 'traiterInscription'])->name('inscription.submit');
Route::post('/deconnexion', [PageController::class, 'deconnexion'])->name('deconnexion');
Route::get('/compte', [PageController::class, 'compte'])->name('compte');
Route::get('/billets/{id}', [PageController::class, 'billet'])->name('billet.show');

// ---------- Administration ----------
Route::prefix('admin')->group(function (): void {
    Route::get('/films', [PageController::class, 'adminFilms'])->name('admin.films');
    Route::get('/films/creer', [PageController::class, 'adminFilmForm'])->name('admin.films.creer');
    Route::post('/films', [PageController::class, 'adminFilmStore'])->name('admin.films.store');
    Route::get('/films/{id}/modifier', [PageController::class, 'adminFilmForm'])->name('admin.films.modifier');
    Route::post('/films/{id}', [PageController::class, 'adminFilmUpdate'])->name('admin.films.update');
    Route::post('/films/{id}/supprimer', [PageController::class, 'adminFilmDelete'])->name('admin.films.delete');

    Route::get('/cinemas', [PageController::class, 'adminCinemas'])->name('admin.cinemas');
    Route::get('/cinemas/creer', [PageController::class, 'adminCinemaForm'])->name('admin.cinemas.creer');
    Route::post('/cinemas', [PageController::class, 'adminCinemaStore'])->name('admin.cinemas.store');
    Route::get('/cinemas/{id}/modifier', [PageController::class, 'adminCinemaForm'])->name('admin.cinemas.modifier');
    Route::post('/cinemas/{id}', [PageController::class, 'adminCinemaUpdate'])->name('admin.cinemas.update');
    Route::post('/cinemas/{id}/supprimer', [PageController::class, 'adminCinemaDelete'])->name('admin.cinemas.delete');
});
