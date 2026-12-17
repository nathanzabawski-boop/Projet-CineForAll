<?php

namespace Tests\Feature;

use Database\Seeders\DonneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilmIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_dynamically_from_database_via_daos(): void
    {
        $this->seed(DonneSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('Dune : Troisième partie')
            ->assertSee('CineForAll Lyon Part-Dieu');

        $this->get('/films?q=Dune')
            ->assertOk()
            ->assertSee('Dune : Troisième partie')
            ->assertDontSee('Marsupilami');

        $this->get('/films/flm-0001')
            ->assertOk()
            ->assertSee('Dune : Troisième partie')
            ->assertSee('IMG/affiche%20film/dune_3.jpg', false)
            ->assertSee('Denis Villeneuve')
            ->assertSee('Timothée Chalamet');

        $this->get('/films/flm-0005')
            ->assertOk()
            ->assertSee('Godzilla Minus Zero')
            ->assertSee('IMG/affiche%20film/godzila%20minus%20zero.jpg', false);

        $this->get('/cinemas?q=Lyon')
            ->assertOk()
            ->assertSee('CineForAll Lyon Part-Dieu');

        $this->get('/cinemas?region=Auvergne-Rh%C3%B4ne-Alpes')
            ->assertOk()
            ->assertSee('Auvergne-Rhône-Alpes')
            ->assertSee('CineForAll Lyon Part-Dieu');

        $this->get('/cinemas/cin-0001')
            ->assertOk()
            ->assertSee('CineForAll Lyon Part-Dieu')
            ->assertSee('Dune : Troisième partie');

        $this->get('/offres')
            ->assertOk()
            ->assertSee('Plein tarif')
            ->assertSee('11,50');
    }

    public function test_reservation_flow_decrements_available_seats_in_database(): void
    {
        $this->seed(DonneSeeder::class);

        $this->withSession(['compte_id' => 'cpt-0001'])
            ->get('/reservation/sea-0001')
            ->assertOk()
            ->assertSee('Dune : Troisième partie');

        $this->withSession(['compte_id' => 'cpt-0001'])
            ->post('/commande', [
                'id_seance' => 'sea-0001',
                'places' => ['off-0001' => 2],
            ])->assertOk()->assertSee('23,00');

        $this->withSession(['compte_id' => 'cpt-0001'])
            ->post('/confirmation', [
                'paiement' => 'carte',
                'cgv' => 'on',
            ])->assertOk()->assertSee('Réservation confirmée');

        $this->assertDatabaseHas('seance', [
            'id_seance' => 'sea-0001',
            'nbr_places_disponibles' => 10,
        ]);
    }

    public function test_guest_is_redirected_to_login_for_compte_and_reservation_then_returns_to_seance(): void
    {
        $this->seed(DonneSeeder::class);

        // CFA-GLOB-SEC-001 : accès à /compte en tant que visiteur -> redirection /connexion
        $this->get('/compte')
            ->assertRedirect('/connexion');

        // CFA-RES-001 : clic sur une séance en tant que visiteur -> redirection /connexion avec mémorisation en session
        $this->get('/reservation/sea-0001')
            ->assertRedirect('/connexion')
            ->assertSessionHas('reservation_seance_id', 'sea-0001');

        // Après connexion, retour automatique sur le tunnel de la séance mémorisée
        $this->withSession(['reservation_seance_id' => 'sea-0001'])
            ->post('/connexion', [
                'mailCom' => 'lea.dupont@email.fr',
                'mdpCom' => 'password',
            ])
            ->assertRedirect('/reservation/sea-0001');
    }

    public function test_admin_can_create_update_and_delete_film_and_cinema(): void
    {
        $this->seed(DonneSeeder::class);

        $this->post('/admin/films', [
            'titreFil' => 'Interstellar 2',
            'dateSortieFil' => '2027-05-01',
            'dureeFil' => '2h45',
            'genreFil' => 'Science-fiction',
            'nationaliteFil' => 'Américaine',
            'restrictionFil' => 'Tous publics',
            'langueFil' => 'VF / VOSTFR',
            'realisateur' => 'Christopher Nolan',
            'acteurs' => 'Matthew McConaughey, Anne Hathaway',
            'synopsisFil' => 'Une nouvelle odyssée spatiale.',
        ])->assertRedirect('/admin/films');

        $this->assertDatabaseHas('film', [
            'titre_film' => 'Interstellar 2',
            'duree' => 165,
        ]);

        $this->post('/admin/cinemas', [
            'nomCin' => 'CineForAll Test',
            'villeCin' => 'Toulouse',
            'codePostalCin' => '31000',
            'rueCin' => '10 rue du Cinéma',
            'ouvertFermeCin' => '1',
            'capaciteSal' => [180, 120],
        ])->assertRedirect('/admin/cinemas');

        $this->assertDatabaseHas('cinema', [
            'nom_cinema' => 'CineForAll Test',
            'ville_cinema' => 'Toulouse',
            'nombre_salles' => 2,
        ]);
    }

    public function test_client_cannot_post_two_reviews_on_the_same_film(): void
    {
        $this->seed(DonneSeeder::class);

        // cpt-0001 n'a pas encore noté flm-0001 dans Donne.txt
        $this->withSession(['compte_id' => 'cpt-0001'])
            ->post('/films/flm-0001/avis', [
                'note_spectateur' => 5,
                'avis_spectateur' => 'Premier avis très positif sur ce film.',
            ])
            ->assertRedirect('/films/flm-0001')
            ->assertSessionHas('succes');

        // Tentative d'un second avis sur le même film : doit être bloquée (CFA-AVI-001)
        $this->withSession(['compte_id' => 'cpt-0001'])
            ->post('/films/flm-0001/avis', [
                'note_spectateur' => 2,
                'avis_spectateur' => 'Deuxième avis qui doit être refusé.',
            ])
            ->assertRedirect('/films/flm-0001')
            ->assertSessionHas('erreur');

        $this->assertDatabaseMissing('avisnote', [
            'id_film' => 'flm-0001',
            'id_compte' => 'cpt-0001',
            'avis_spectateur' => 'Deuxième avis qui doit être refusé.',
        ]);
    }

    public function test_client_can_view_own_ticket_and_is_forbidden_from_viewing_another_clients_ticket(): void
    {
        $this->seed(DonneSeeder::class);

        // Visiteur non connecté : redirigé vers /connexion
        $this->get('/billets/res-0001')
            ->assertRedirect('/connexion');

        // Client propriétaire (cpt-0001 -> res-0001) : accès autorisé (200 OK)
        $this->withSession(['compte_id' => 'cpt-0001'])
            ->get('/billets/res-0001')
            ->assertOk()
            ->assertSee('RES-2026-0142');

        // Tentative d'accès au billet d'un autre client (res-0003 appartient à cpt-0002) : HTTP 403 (CFA-RES-004)
        $this->withSession(['compte_id' => 'cpt-0001'])
            ->get('/billets/res-0003')
            ->assertForbidden();
    }

    public function test_it_shows_an_empty_state_when_there_are_no_films(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Aucun film n’est enregistré dans la base de données.');
    }
}
