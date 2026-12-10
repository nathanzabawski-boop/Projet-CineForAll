<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AjoutFilmsSeeder extends Seeder
{
    /**
     * Lit le fichier SQL des films supplémentaires (database/data/ajout_100_films.sql)
     * et insère les réalisateurs, acteurs, films et leurs liens en base de données.
     * Compatible MySQL et SQLite, sans risque de doublon.
     */
    public function run(): void
    {
        $chemin = database_path('data/ajout_100_films.sql');
        if (! file_exists($chemin)) {
            $chemin = base_path('ajout 100 film.txt');
        }

        if (! file_exists($chemin)) {
            if ($this->command !== null) {
                $this->command->warn('Fichier des films supplémentaires introuvable : ' . $chemin);
            }

            return;
        }

        $contenuSql = file_get_contents($chemin);
        if ($contenuSql === false) {
            return;
        }

        $tables = $this->extraireInsertions($contenuSql);

        // Ordre d'insertion respectant les clés étrangères
        $ordreTables = [
            'realisateur',
            'acteur',
            'film',
            'film_realisateur',
            'film_acteur',
        ];

        foreach ($ordreTables as $nomTable) {
            if (! isset($tables[$nomTable])) {
                continue;
            }

            $lignes = $tables[$nomTable];
            $lots = array_chunk($lignes, 100);

            foreach ($lots as $lot) {
                DB::table($nomTable)->insertOrIgnore($lot);
            }
        }
    }

    /**
     * Extrait les instructions INSERT (ou INSERT IGNORE) du fichier SQL
     * et retourne un tableau associatif [nom_table => liste_de_lignes].
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function extraireInsertions(string $sql): array
    {
        $resultat = [];
        $motif = '/INSERT\s+(?:IGNORE\s+)?INTO\s+`([^`]+)`\s*\(([^)]+)\)\s*VALUES\s*(.*?);\s*(?:\r?\n|$)/si';

        if (! preg_match_all($motif, $sql, $correspondances, PREG_SET_ORDER)) {
            return $resultat;
        }

        foreach ($correspondances as $bloc) {
            $nomTable = strtolower(trim($bloc[1]));
            $colonnesBrutes = explode(',', $bloc[2]);
            $colonnes = [];

            foreach ($colonnesBrutes as $col) {
                $colonnes[] = trim($col, " \t\n\r`");
            }

            $tuples = $this->decouperTuples($bloc[3]);

            foreach ($tuples as $valeurs) {
                if (count($valeurs) !== count($colonnes)) {
                    continue;
                }

                $ligne = [];
                $index = 0;
                foreach ($colonnes as $nomColonne) {
                    $valeur = $valeurs[$index];

                    if (strtoupper($valeur) === 'NULL') {
                        $ligne[$nomColonne] = null;
                    } elseif ($nomColonne === 'duree' || $nomColonne === 'publie') {
                        $ligne[$nomColonne] = (int) $valeur;
                    } else {
                        $ligne[$nomColonne] = $valeur;
                    }

                    $index++;
                }

                $resultat[$nomTable][] = $ligne;
            }
        }

        return $resultat;
    }

    /**
     * Découpe une suite de tuples SQL "(val1, 'val2'), (...)" en tableaux de valeurs.
     *
     * @return list<list<string>>
     */
    private function decouperTuples(string $texteValues): array
    {
        $lignes = [];
        $ligneCourante = [];
        $valeurCourante = '';
        $dansTuple = false;
        $dansChaine = false;
        $longueur = strlen($texteValues);

        for ($i = 0; $i < $longueur; $i++) {
            $caractere = $texteValues[$i];

            if ($dansChaine) {
                if ($caractere === "'" && $i + 1 < $longueur && $texteValues[$i + 1] === "'") {
                    $valeurCourante .= "'";
                    $i++;
                } elseif ($caractere === '\\' && $i + 1 < $longueur) {
                    $valeurCourante .= $texteValues[$i + 1];
                    $i++;
                } elseif ($caractere === "'") {
                    $dansChaine = false;
                } else {
                    $valeurCourante .= $caractere;
                }

                continue;
            }

            if ($caractere === "'") {
                $dansChaine = true;
            } elseif ($caractere === '(' && ! $dansTuple) {
                $dansTuple = true;
                $ligneCourante = [];
                $valeurCourante = '';
            } elseif ($caractere === ',' && $dansTuple) {
                $ligneCourante[] = trim($valeurCourante);
                $valeurCourante = '';
            } elseif ($caractere === ')' && $dansTuple) {
                $ligneCourante[] = trim($valeurCourante);
                $lignes[] = $ligneCourante;
                $dansTuple = false;
                $valeurCourante = '';
            } elseif ($dansTuple) {
                $valeurCourante .= $caractere;
            }
        }

        return $lignes;
    }
}
