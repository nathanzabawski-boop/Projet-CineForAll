<?php

use Database\Seeders\AjoutFilmsSeeder;
use Database\Seeders\CinemaFranceSeeder;
use Database\Seeders\DonneSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Insère automatiquement toutes les données CineForAll (Donne, films étendus et cinémas de France)
     * lors de l'exécution de `php artisan migrate` ou `php artisan migrate:fresh`.
     */
    public function up(): void
    {
        // En mode tests automatisés (PHPUnit), chaque test décide des données à charger
        if (app()->runningUnitTests()) {
            return;
        }

        $donneSeeder = new DonneSeeder();
        $donneSeeder->run();

        $ajoutFilmsSeeder = new AjoutFilmsSeeder();
        $ajoutFilmsSeeder->run();

        $cinemaFranceSeeder = new CinemaFranceSeeder();
        $cinemaFranceSeeder->run();
    }

    public function down(): void
    {
        // Les tables sont supprimées par la migration précédente lors d'un rollback complet.
    }
};
