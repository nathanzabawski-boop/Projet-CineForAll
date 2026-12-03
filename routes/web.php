<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// ---------- Pages publiques ----------
Route::get('/', [PageController::class, 'accueil'])->name('accueil');
Route::get('/films', [PageController::class, 'catalogue'])->name('catalogue');
Route::get('/films/{id}', [PageController::class, 'film'])->name('film');
Route::get('/cinemas', [PageController::class, 'cinemas'])->name('cinemas');
Route::get('/cinemas/{id}', [PageController::class, 'seances'])->name('cinema.seances');
Route::get('/seances', [PageController::class, 'seances'])->name('seances');
Route::get('/offres', [PageController::class, 'offres'])->name('offres');

// ---------- Réservation ----------
Route::get('/reservation/{id}', [PageController::class, 'reservation'])->name('reservation');
Route::match(['get', 'post'], '/commande', [PageController::class, 'commandeRecap'])->name('commande');
Route::match(['get', 'post'], '/confirmation', [PageController::class, 'confirmation'])->name('confirmation');

// ---------- Compte ----------
Route::get('/connexion', [PageController::class, 'connexion'])->name('connexion');
Route::get('/inscription', [PageController::class, 'inscription'])->name('inscription');
Route::get('/compte', [PageController::class, 'compte'])->name('compte');

// ---------- Administration (BACK : à protéger avec un middleware rôle Admin) ----------
Route::prefix('admin')->group(function () {
    Route::get('/films', [PageController::class, 'adminFilms'])->name('admin.films');
    Route::get('/films/creer', [PageController::class, 'adminFilmForm'])->name('admin.films.creer');
    Route::get('/films/{id}/modifier', [PageController::class, 'adminFilmForm'])->name('admin.films.modifier');
    Route::get('/cinemas', [PageController::class, 'adminCinemas'])->name('admin.cinemas');
    Route::get('/cinemas/{id}/modifier', [PageController::class, 'adminCinemaForm'])->name('admin.cinemas.modifier');
});

