<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DonneSeeder extends Seeder
{
    /**
     * Parse dynamiquement le fichier Donne.txt et insère toutes les données
     * dans le schéma normalisé (sans erreur d'accents, de types ou de doublons).
     */
    public function run(): void
    {
        $path = base_path('Donne.txt');

        if (! file_exists($path)) {
            $this->command?->warn("Fichier introuvable : {$path}");

            return;
        }

        $sql = file_get_contents($path);
        $rawTables = $this->parseInsertStatements($sql);

        // 1. Cinémas (12 cinémas CineForAll Rhône-Alpes)
        $cinemas = [];
        foreach ($rawTables['CINEMA'] ?? [] as $row) {
            $cinemas[] = [
                'id_cinema' => $row['id_cinema'],
                'nom_cinema' => $row['nom_cinema'],
                'ville_cinema' => $row['ville_cinema'],
                'rue_cinema' => $row['rue_cinema'],
                'nombre_salles' => (int) $row['nombre_salles'],
                'heure_ouverture' => $row['heure_ouverture'],
                'heure_fermeture' => $row['heure_fermeture'],
                'ouvert_ferme' => (bool) ((int) ($row['ouvert_fermé'] ?? $row['ouvert_ferme'] ?? 1)),
                'code_postal' => $row['code_postal'],
                'presentation_cinema' => $row['presentation_cinema'],
                'tel_cinema' => $row['tel_cinema'],
                'accessibilite' => $row['accesibilité'] ?? $row['accessibilite'] ?? 'Accessible PMR',
            ];
        }
        if ($cinemas !== []) {
            DB::table('cinema')->upsert($cinemas, ['id_cinema'], [
                'nom_cinema', 'ville_cinema', 'rue_cinema', 'nombre_salles',
                'heure_ouverture', 'heure_fermeture', 'ouvert_ferme', 'code_postal',
                'presentation_cinema', 'tel_cinema', 'accessibilite',
            ]);
        }

        // Mapping 1-N depuis les tables de jointure de Donne.txt
        $salleToCinema = [];
        foreach ($rawTables['CINEMA_SALLE'] ?? [] as $row) {
            $salleToCinema[$row['id_salle']] = $row['id_cinema'];
        }

        // 2. Salles
        $salles = [];
        foreach ($rawTables['SALLE'] ?? [] as $row) {
            $cinemaId = $salleToCinema[$row['id_salle']] ?? 'cin-0001';
            $salles[] = [
                'id_salle' => $row['id_salle'],
                'id_cinema' => $cinemaId,
                'numero_salle' => $row['numero_salle'],
                'nbr_places' => (int) $row['nbr_places'],
            ];
        }
        if ($salles !== []) {
            DB::table('salle')->upsert($salles, ['id_salle'], ['id_cinema', 'numero_salle', 'nbr_places']);
        }

        // 3. Comptes (mot de passe par défaut : "password" hashé en bcrypt pour permettre la connexion réelle)
        $defaultPasswordHash = Hash::make('password');
        $comptes = [];
        foreach ($rawTables['COMPTE'] ?? [] as $row) {
            $comptes[] = [
                'id_compte' => $row['id_compte'],
                'mail_compte' => $row['mail_compte'],
                'mdp_compte' => $defaultPasswordHash,
                'nom_client' => $row['nom_client'],
                'pre_client' => $row['pre_client'],
                'adresse_client' => $row['adresse_client'],
                'ville_client' => $row['ville_client'],
                'cp_client' => $row['cp_client'],
                'portable_client' => $row['portable_client'],
                'date_naissance_client' => $row['date_naissance_client'],
                'actualites' => (bool) ((int) ($row['actualités'] ?? $row['actualites'] ?? 0)),
            ];
        }
        if ($comptes !== []) {
            DB::table('compte')->upsert($comptes, ['id_compte'], [
                'mail_compte', 'nom_client', 'pre_client', 'adresse_client',
                'ville_client', 'cp_client', 'portable_client', 'date_naissance_client', 'actualites',
            ]);
        }

        // 4. Administrateurs (mot de passe par défaut : "admin123")
        $adminPasswordHash = Hash::make('admin123');
        $admins = [];
        foreach ($rawTables['ADMIN'] ?? [] as $row) {
            $admins[] = [
                'id_admin' => $row['id_admin'],
                'nom_admin' => $row['nom_admin'],
                'pre_admin' => $row['pre_admin'],
                'mail_admin' => $row['mail_admin'],
                'portable_admin' => $row['portable_admin'],
                'identifiant_admin' => $row['identifiant_admin'],
                'mdp_admin' => $adminPasswordHash,
            ];
        }
        if ($admins !== []) {
            DB::table('admin')->upsert($admins, ['id_admin'], [
                'nom_admin', 'pre_admin', 'mail_admin', 'portable_admin', 'identifiant_admin',
            ]);
        }

        // 5. Films
        $films = [];
        foreach ($rawTables['FILM'] ?? [] as $row) {
            $films[] = [
                'id_film' => $row['id_film'],
                'titre_film' => $row['titre_film'],
                'affiche_film' => $row['affiche_film'],
                'date_sortie' => $row['date_sortie'],
                'synopsis' => $row['synopsis'],
                'genre' => $row['genre'],
                'duree' => $this->parseDurationToMinutes($row['durée'] ?? $row['duree'] ?? '2h00'),
                'nationalite' => $row['nationalité'] ?? $row['nationalite'] ?? null,
                'restriction' => $row['restriction'],
                'langue_film' => $row['langue_film'],
                'publie' => true,
            ];
        }
        if ($films !== []) {
            DB::table('film')->upsert($films, ['id_film'], [
                'titre_film', 'affiche_film', 'date_sortie', 'synopsis', 'genre',
                'duree', 'nationalite', 'restriction', 'langue_film', 'publie',
            ]);
        }

        // 6. Réalisateurs & Acteurs
        $realisateurs = [];
        foreach ($rawTables['REALISATEUR'] ?? [] as $row) {
            $realisateurs[] = [
                'id_real' => $row['id_real'],
                'nom_real' => $row['nom_real'],
                'pre_real' => $row['pre_real'],
                'date_naissance_real' => $row['date_naissance_real'],
                'presentation_real' => $row['presentation_real'],
                'prochaine_sortie_real' => $row['prochaine_sortie_real'],
            ];
        }
        if ($realisateurs !== []) {
            DB::table('realisateur')->upsert($realisateurs, ['id_real'], [
                'nom_real', 'pre_real', 'date_naissance_real', 'presentation_real', 'prochaine_sortie_real',
            ]);
        }

        $acteurs = [];
        foreach ($rawTables['ACTEUR'] ?? [] as $row) {
            $acteurs[] = [
                'id_acteur' => $row['id_acteur'],
                'nom_acteur' => $row['nom_acteur'],
                'pre_acteur' => $row['pre_acteur'],
                'pays_acteur' => $row['pays_acteur'],
                'presentation_acteur' => $row['presentation_acteur'],
            ];
        }
        if ($acteurs !== []) {
            DB::table('acteur')->upsert($acteurs, ['id_acteur'], [
                'nom_acteur', 'pre_acteur', 'pays_acteur', 'presentation_acteur',
            ]);
        }

        // Tables pivots N-N : film_realisateur & film_acteur
        foreach ($rawTables['FILM_REALISATEUR'] ?? [] as $row) {
            DB::table('film_realisateur')->insertOrIgnore([
                'id_film' => $row['id_film'],
                'id_real' => $row['id_real'],
            ]);
        }

        foreach ($rawTables['FILM_ACTEUR'] ?? [] as $row) {
            DB::table('film_acteur')->insertOrIgnore([
                'id_film' => $row['id_film'],
                'id_acteur' => $row['id_acteur'],
            ]);
        }

        // 7. Offres tarifaires (conversion propre de '11.50 €' -> 11.50)
        $conditionsOffres = [
            'off-0001' => 'À partir de 26 ans',
            'off-0002' => 'Sur présentation de la carte étudiante',
            'off-0003' => 'Accompagné d’un adulte',
            'off-0004' => 'Pour toutes les séances avant 12h',
            'off-0005' => 'Sur présentation d’un justificatif (+65 ans)',
            'off-0006' => '2 places pour la même séance le week-end',
            'off-0007' => '4 places au choix pour une même séance',
            'off-0008' => 'Pour les membres du Ciné-Club CineForAll',
            'off-0009' => 'Séance IMAX 3D lunettes incluses',
            'off-0010' => 'Sur présentation de l’attestation France Travail',
        ];

        $offres = [];
        foreach ($rawTables['OFFRE'] ?? [] as $row) {
            $offres[] = [
                'id_offre' => $row['id_offre'],
                'libelle_offre' => $row['libelle_offre'],
                'condition_offre' => $conditionsOffres[$row['id_offre']] ?? 'Valable dans tous les cinémas CineForAll',
                'tarif' => $this->parsePriceToDecimal($row['tarif']),
            ];
        }
        if ($offres !== []) {
            DB::table('offre')->upsert($offres, ['id_offre'], ['libelle_offre', 'condition_offre', 'tarif']);
        }

        // 8. Séances (résolution des jointures SEANCE_FILM, SEANCE_SALLE, SEANCE_ADMIN)
        $seanceToFilm = [];
        foreach ($rawTables['SEANCE_FILM'] ?? [] as $row) {
            $seanceToFilm[$row['id_seance']] = $row['id_film'];
        }
        $seanceToSalle = [];
        foreach ($rawTables['SEANCE_SALLE'] ?? [] as $row) {
            $seanceToSalle[$row['id_seance']] = $row['id_salle'];
        }
        $seanceToAdmin = [];
        foreach ($rawTables['SEANCE_ADMIN'] ?? [] as $row) {
            $seanceToAdmin[$row['id_seance']] = $row['id_admin'];
        }

        $seances = [];
        foreach ($rawTables['SEANCE'] ?? [] as $row) {
            $id = $row['id_seance'];
            $seances[] = [
                'id_seance' => $id,
                'id_film' => $seanceToFilm[$id] ?? 'flm-0001',
                'id_salle' => $seanceToSalle[$id] ?? 'sal-0001',
                'id_admin' => $seanceToAdmin[$id] ?? null,
                'date_seance' => $row['date_seance'],
                'heure_seance' => $row['heure_seance'],
                'duree_seance' => $this->parseDurationToMinutes($row['duree_seance'] ?? '2h00'),
                'version' => $row['version'] ?? 'VF',
                'nbr_places_disponibles' => (int) $row['nbr_places_disponibles'],
            ];
        }
        if ($seances !== []) {
            DB::table('seance')->upsert($seances, ['id_seance'], [
                'id_film', 'id_salle', 'id_admin', 'date_seance', 'heure_seance',
                'duree_seance', 'version', 'nbr_places_disponibles',
            ]);
        }

        // 9. Réservations (résolution des jointures RESERVATION_COMPTE, RESERVATION_OFFRE, RESERVATION_SEANCE)
        $resToCompte = [];
        foreach ($rawTables['RESERVATION_COMPTE'] ?? [] as $row) {
            $resToCompte[$row['id_reservation']] = $row['id_compte'];
        }
        $resToOffre = [];
        foreach ($rawTables['RESERVATION_OFFRE'] ?? [] as $row) {
            $resToOffre[$row['id_reservation']] = $row['id_offre'];
        }
        $resToSeance = [];
        foreach ($rawTables['RESERVATION_SEANCE'] ?? [] as $row) {
            $resToSeance[$row['id_reservation']] = $row['id_seance'];
        }

        $reservations = [];
        foreach ($rawTables['RESERVATION'] ?? [] as $row) {
            $id = $row['id_reservation'];
            $reservations[] = [
                'id_reservation' => $id,
                'reference_reservation' => $row['reference_reservation'],
                'id_compte' => $resToCompte[$id] ?? 'cpt-0001',
                'id_seance' => $resToSeance[$id] ?? 'sea-0001',
                'id_offre' => $resToOffre[$id] ?? 'off-0001',
                'date_reservation' => $row['date_reservation'],
                'nbr_places_reservation' => (int) $row['nbr_places_reservation'],
                'statut' => $row['statut'] ?? 'Confirmée',
                'moyen_paiement' => $row['moyen_paiement'] ?? 'Carte bancaire',
            ];
        }
        if ($reservations !== []) {
            DB::table('reservation')->upsert($reservations, ['id_reservation'], [
                'reference_reservation', 'id_compte', 'id_seance', 'id_offre',
                'date_reservation', 'nbr_places_reservation', 'statut', 'moyen_paiement',
            ]);
        }

        // 10. Avis & Notes (résolution des jointures AVISNOTE_COMPTE, AVISNOTE_FILM)
        $avisToCompte = [];
        foreach ($rawTables['AVISNOTE_COMPTE'] ?? [] as $row) {
            $avisToCompte[$row['id_avis']] = $row['id_compte'];
        }
        $avisToFilm = [];
        foreach ($rawTables['AVISNOTE_FILM'] ?? [] as $row) {
            $avisToFilm[$row['id_avis']] = $row['id_film'];
        }

        $avis = [];
        foreach ($rawTables['AVISNOTE'] ?? [] as $row) {
            $id = $row['id_avis'];
            $avis[] = [
                'id_avis' => $id,
                'id_film' => $avisToFilm[$id] ?? 'flm-0001',
                'id_compte' => $avisToCompte[$id] ?? $row['compte_avis'] ?? 'cpt-0001',
                'note_spectateur' => max(1, min(5, (int) $row['note_spectateur'])),
                'avis_spectateur' => $row['avis_spectateur'],
                'date_avis' => $row['date_avis'],
            ];
        }
        if ($avis !== []) {
            DB::table('avisnote')->upsert($avis, ['id_avis'], [
                'id_film', 'id_compte', 'note_spectateur', 'avis_spectateur', 'date_avis',
            ]);
        }
    }

    /**
     * Extrait les blocs INSERT INTO `TABLE` (`col1`, ...) VALUES (...); depuis un script SQL.
     *
     * @return array<string, list<array<string, string>>>
     */
    private function parseInsertStatements(string $sql): array
    {
        $tables = [];
        $pattern = '/INSERT\s+INTO\s+`([^`]+)`\s*\(([^)]+)\)\s*VALUES\s*(.*?);/si';

        if (! preg_match_all($pattern, $sql, $matches, PREG_SET_ORDER)) {
            return $tables;
        }

        foreach ($matches as $match) {
            $tableName = strtoupper(trim($match[1]));
            $columns = array_map(
                static fn (string $col): string => trim($col, " \t\n\r`"),
                explode(',', $match[2])
            );

            $tuples = $this->parseValuesTuples($match[3]);
            foreach ($tuples as $values) {
                if (count($values) === count($columns)) {
                    $tables[$tableName][] = array_combine($columns, $values);
                }
            }
        }

        return $tables;
    }

    /**
     * Parse une liste de tuples SQL `(val1, 'val2'), (...)` en gérant les apostrophes échappées.
     *
     * @return list<list<string>>
     */
    private function parseValuesTuples(string $valuesSql): array
    {
        $rows = [];
        $currentRow = [];
        $currentVal = '';
        $inTuple = false;
        $inString = false;
        $len = strlen($valuesSql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $valuesSql[$i];

            if ($inString) {
                if ($ch === "'" && $i + 1 < $len && $valuesSql[$i + 1] === "'") {
                    $currentVal .= "'";
                    $i++;
                } elseif ($ch === '\\' && $i + 1 < $len) {
                    $currentVal .= $valuesSql[$i + 1];
                    $i++;
                } elseif ($ch === "'") {
                    $inString = false;
                } else {
                    $currentVal .= $ch;
                }

                continue;
            }

            if ($ch === "'") {
                $inString = true;
            } elseif ($ch === '(' && ! $inTuple) {
                $inTuple = true;
                $currentRow = [];
                $currentVal = '';
            } elseif ($ch === ',' && $inTuple) {
                $currentRow[] = trim($currentVal);
                $currentVal = '';
            } elseif ($ch === ')' && $inTuple) {
                $currentRow[] = trim($currentVal);
                $rows[] = $currentRow;
                $inTuple = false;
                $currentVal = '';
            } elseif ($inTuple) {
                $currentVal .= $ch;
            }
        }

        return $rows;
    }

    /**
     * Convertit une durée '2h36' ou '156' en nombre entier de minutes.
     */
    private function parseDurationToMinutes(string $raw): int
    {
        $raw = trim($raw);

        if (preg_match('/^(\d+)\s*h\s*(\d{0,2})$/i', $raw, $m)) {
            return ((int) $m[1] * 60) + (int) ($m[2] ?: 0);
        }

        $minutes = (int) preg_replace('/\D+/', '', $raw);

        return $minutes > 0 ? $minutes : 120;
    }

    /**
     * Convertit un tarif texte '11.50 €' ou '8,90 €' en float décimal.
     */
    private function parsePriceToDecimal(string $raw): float
    {
        $cleaned = str_replace([',', '€', ' '], ['.', '', ''], $raw);

        return round((float) $cleaned, 2);
    }
}
