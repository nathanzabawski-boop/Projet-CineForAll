<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CinemaFranceSeeder extends Seeder
{
    /**
     * Importe dynamiquement l'ensemble des cinémas français depuis "Cinema en france.txt"
     * par lots (chunks) avec upsert pour garantir rapidité et idempotence.
     */
    public function run(): void
    {
        $path = base_path('Cinema en france.txt');

        if (! file_exists($path)) {
            $this->command?->warn("Fichier introuvable : {$path}");

            return;
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return;
        }

        // Ignore la ligne d'en-tête TSV
        fgets($handle);

        $cinemaBatch = [];
        $salleBatch = [];
        $chunkSize = 250;

        while (($line = fgets($handle)) !== false) {
            $line = trim($line, "\r\n");

            if ($line === '') {
                continue;
            }

            $cols = explode("\t", $line);

            if (count($cols) < 12) {
                continue;
            }

            $idCinema = trim($cols[0]);

            if ($idCinema === '') {
                continue;
            }

            $nbSalles = max(1, (int) trim($cols[4]));
            $ouvert = mb_strtolower(trim($cols[7])) === 'ouvert' || trim($cols[7]) === '1';

            $cinemaBatch[] = [
                'id_cinema' => $idCinema,
                'nom_cinema' => trim($cols[1]),
                'ville_cinema' => trim($cols[2]),
                'rue_cinema' => trim($cols[3]),
                'nombre_salles' => $nbSalles,
                'heure_ouverture' => trim($cols[5]),
                'heure_fermeture' => trim($cols[6]),
                'ouvert_ferme' => $ouvert,
                'code_postal' => trim($cols[8]),
                'presentation_cinema' => trim($cols[9]),
                'tel_cinema' => trim($cols[10]),
                'accessibilite' => trim($cols[11]),
            ];

            // Crée une salle principale par cinéma importé pour permettre la programmation de séances
            $salleBatch[] = [
                'id_salle' => 'sal-fr-'.$idCinema,
                'id_cinema' => $idCinema,
                'numero_salle' => 'Salle 1',
                'nbr_places' => min(350, max(80, $nbSalles * 45)),
            ];

            if (count($cinemaBatch) >= $chunkSize) {
                $this->flushBatches($cinemaBatch, $salleBatch);
                $cinemaBatch = [];
                $salleBatch = [];
            }
        }

        fclose($handle);

        if ($cinemaBatch !== []) {
            $this->flushBatches($cinemaBatch, $salleBatch);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $cinemaBatch
     * @param  list<array<string, mixed>>  $salleBatch
     */
    private function flushBatches(array $cinemaBatch, array $salleBatch): void
    {
        DB::table('cinema')->upsert($cinemaBatch, ['id_cinema'], [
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

        DB::table('salle')->upsert($salleBatch, ['id_salle'], [
            'id_cinema',
            'numero_salle',
            'nbr_places',
        ]);
    }
}
