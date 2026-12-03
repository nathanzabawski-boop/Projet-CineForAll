<?php

namespace Tests\Feature;

use Database\Seeders\CinemaFranceSeeder;
use Database\Seeders\DonneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CinemaDatabaseMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalized_schema_exists_without_legacy_redundant_tables(): void
    {
        foreach ([
            'cinema',
            'salle',
            'compte',
            'admin',
            'film',
            'realisateur',
            'acteur',
            'film_realisateur',
            'film_acteur',
            'offre',
            'seance',
            'reservation',
            'avisnote',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "La table {$table} doit exister.");
        }

        $this->assertFalse(Schema::hasTable('films'));
        $this->assertFalse(Schema::hasTable('film_seance'));
        $this->assertTrue(Schema::hasColumn('cinema', 'ouvert_ferme'));
        $this->assertTrue(Schema::hasColumn('cinema', 'accessibilite'));
        $this->assertTrue(Schema::hasColumn('film', 'duree'));
        $this->assertTrue(Schema::hasColumn('film', 'nationalite'));
    }

    public function test_donne_seeder_and_cinema_france_seeder_import_all_data_idempotently(): void
    {
        $this->seed(DonneSeeder::class);

        $this->assertDatabaseCount('cinema', 12);
        $this->assertDatabaseCount('salle', 16);
        $this->assertDatabaseCount('compte', 10);
        $this->assertDatabaseCount('admin', 3);
        $this->assertDatabaseCount('film', 10);
        $this->assertDatabaseCount('realisateur', 10);
        $this->assertDatabaseCount('acteur', 13);
        $this->assertDatabaseCount('offre', 10);
        $this->assertDatabaseCount('seance', 10);
        $this->assertDatabaseCount('reservation', 10);
        $this->assertDatabaseCount('avisnote', 10);

        $this->seed(CinemaFranceSeeder::class);

        $this->assertDatabaseCount('cinema', 2072);
        $this->assertDatabaseHas('cinema', [
            'id_cinema' => 'cin-0001',
            'nom_cinema' => 'CineForAll Lyon Part-Dieu',
        ]);
        $this->assertDatabaseHas('cinema', [
            'id_cinema' => '311',
            'nom_cinema' => 'GRAND REX',
            'code_postal' => '75002',
        ]);

        // Vérifie l'idempotence (relancer le seeder ne crée ni erreur ni doublon)
        $this->seed(DonneSeeder::class);
        $this->assertDatabaseCount('cinema', 2072);
    }
}
