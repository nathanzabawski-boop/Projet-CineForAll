<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Peuple la base de données avec le jeu de données CineForAll (Donne.txt)
     * et le référentiel national des cinémas français (Cinema en france.txt).
     */
    public function run(): void
    {
        $this->call([
            DonneSeeder::class,
            CinemaFranceSeeder::class,
        ]);
    }
}
