<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CinemaFranceSeeder extends Seeder
{
    /**
     * Lit le fichier "Cinema en france.txt" ligne par ligne et enregistre
     * tous les cinémas français + leur salle principale en base de données.
     */
    public function run(): void
    {
        $cheminFichier = database_path('data/cinemas_france.tsv');

        if (! file_exists($cheminFichier)) {
            $cheminFichier = base_path('Cinema en france.txt');
        }

        if (! file_exists($cheminFichier)) {
            $cheminFichier = base_path('Cinema_en_france.txt');
        }

        if (! file_exists($cheminFichier)) {
            if ($this->command !== null) {
                $this->command->warn('Fichier introuvable : '.$cheminFichier);
            }

            return;
        }

        $fichier = fopen($cheminFichier, 'rb');
        if ($fichier === false) {
            return;
        }

        // On saute la première ligne car ce sont les noms des colonnes
        fgets($fichier);

        $lotCinemas = [];
        $lotSalles = [];
        $tailleLot = 250;

        while (($ligne = fgets($fichier)) !== false) {
            $ligne = trim($ligne, "\r\n");

            if ($ligne === '') {
                continue;
            }

            // Chaque colonne est séparée par une tabulation (\t)
            $colonnes = explode("\t", $ligne);
            if (count($colonnes) < 12) {
                continue;
            }

            $idCinema = trim($colonnes[0]);
            if ($idCinema === '') {
                continue;
            }

            // Nombre de salles : au minimum 1
            $nombreSalles = (int) trim($colonnes[4]);
            if ($nombreSalles < 1) {
                $nombreSalles = 1;
            }

            // Statut ouvert / fermé : on convertit "Ouvert" ou "1" en booléen (true / false)
            $texteOuvert = mb_strtolower(trim($colonnes[7]));
            if ($texteOuvert === 'ouvert' || $texteOuvert === '1') {
                $estOuvert = true;
            } else {
                $estOuvert = false;
            }

            $lotCinemas[] = [
                'id_cinema' => $idCinema,
                'nom_cinema' => trim($colonnes[1]),
                'ville_cinema' => trim($colonnes[2]),
                'rue_cinema' => trim($colonnes[3]),
                'nombre_salles' => $nombreSalles,
                'heure_ouverture' => trim($colonnes[5]),
                'heure_fermeture' => trim($colonnes[6]),
                'ouvert_ferme' => $estOuvert,
                'code_postal' => trim($colonnes[8]),
                'presentation_cinema' => trim($colonnes[9]),
                'tel_cinema' => trim($colonnes[10]),
                'accessibilite' => trim($colonnes[11]),
            ];

            // Calcul d'une capacité réaliste entre 80 et 350 places pour la Salle 1
            $capacite = $nombreSalles * 45;
            if ($capacite < 80) {
                $capacite = 80;
            }
            if ($capacite > 350) {
                $capacite = 350;
            }

            $lotSalles[] = [
                'id_salle' => 'sal-fr-'.$idCinema,
                'id_cinema' => $idCinema,
                'numero_salle' => 'Salle 1',
                'nbr_places' => $capacite,
            ];

            // Dès qu'on atteint 250 cinémas, on les envoie en base d'un seul coup
            if (count($lotCinemas) >= $tailleLot) {
                $this->enregistrerLot($lotCinemas, $lotSalles);
                $lotCinemas = [];
                $lotSalles = [];
            }
        }

        fclose($fichier);

        // On enregistre les derniers cinémas restants
        if (count($lotCinemas) > 0) {
            $this->enregistrerLot($lotCinemas, $lotSalles);
        }
    }

    /**
     * Insère ou met à jour un lot de cinémas et de salles sans créer de doublon.
     *
     * @param  list<array<string, mixed>>  $lotCinemas
     * @param  list<array<string, mixed>>  $lotSalles
     */
    private function enregistrerLot(array $lotCinemas, array $lotSalles): void
    {
        DB::table('cinema')->upsert($lotCinemas, ['id_cinema'], [
            'nom_cinema',
            'ville_cinema',
            'rue_cinema',
            'nombre_salles',
            'heure_ouverture',
            'heure_fermeture',
            'ouvert_ferme',
            'code_postal',
            'presentation_cinema',
            'tel_cinema',
            'accessibilite',
        ]);

        DB::table('salle')->upsert($lotSalles, ['id_salle'], [
            'id_cinema',
            'numero_salle',
            'nbr_places',
        ]);
    }
}
