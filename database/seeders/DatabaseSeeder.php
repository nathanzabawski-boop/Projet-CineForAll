<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Peuple la base de données complète :
     * 1. DonneSeeder : données de base CineForAll (12 cinémas, 10 films, comptes, séances, offres, avis)
     * 2. AjoutFilmsSeeder : catalogue étendu des films, réalisateurs et acteurs
     * 3. CinemaFranceSeeder : les 2 060 cinémas français et leurs salles
     */
    public function run(): void
    {
        $this->call([
            DonneSeeder::class,
            AjoutFilmsSeeder::class,
            CinemaFranceSeeder::class,
        ]);
    }
}
