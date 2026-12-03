<?php

namespace Tests\Feature;

use Database\Seeders\CinemaCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilmIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_displays_films_and_related_cinema_information_from_the_database(): void
    {
        $this->seed(CinemaCatalogSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('10 film(s)')
            ->assertSee('Hunger Games : Lever de soleil sur la moisson')
            ->assertSee('Francis Lawrence')
            ->assertSee('Ciné Lumière Bellecour')
            ->assertSee('Une claque visuelle et émotionnelle')
            ->assertSee('Rachel Zegler')
            ->assertSee('Salle 1 - IMAX Laser')
            ->assertSee('Capacité 420 places')
            ->assertSee('Accès PMR complet, boucles magnétiques')
            ->assertDontSee('src="hg_lever_soleil.jpg"', false)
            ->assertSee('4.7 / 5');
    }

    public function test_it_seeds_the_complete_catalog_dataset(): void
    {
        $this->seed(CinemaCatalogSeeder::class);

        foreach ([
            'film',
            'realisateur',
            'acteur',
            'film_acteur',
            'salle',
            'offre',
            'seance',
            'film_seance',
            'avisnote',
        ] as $table) {
            $this->assertDatabaseCount($table, 10);
        }

        $this->assertDatabaseCount('cinema', 3);
    }

    public function test_it_shows_an_empty_state_when_there_are_no_films(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Aucun film n’est enregistré dans la base de données.');
    }
}
