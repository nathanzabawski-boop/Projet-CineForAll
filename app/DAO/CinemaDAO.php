<?php

namespace App\DAO;

use App\Models\Cinema;
use App\Models\Salle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CinemaDAO
{
    /**
     * Retourne les 3 cinémas mis en avant sur la page d'accueil.
     *
     * @return Collection<int, Cinema>
     */
    public function findFeatured(int $limit = 3): Collection
    {
        $cinemasPhares = Cinema::query()
            ->whereIn('id_cinema', ['cin-0001', 'cin-0002', 'cin-0003'])
            ->orderBy('id_cinema')
            ->get();

        if ($cinemasPhares->count() < $limit) {
            return Cinema::query()->orderBy('nom_cinema')->limit($limit)->get();
        }

        return $cinemasPhares;
    }

    /**
     * Retourne les principaux cinémas du réseau CineForAll pour les listes déroulantes.
     *
     * @return Collection<int, Cinema>
     */
    public function findNetworkCinemas(int $limit = 30): Collection
    {
        return Cinema::query()
            ->orderByRaw("CASE WHEN id_cinema LIKE 'cin-%' THEN 0 ELSE 1 END")
            ->orderBy('ville_cinema')
            ->orderBy('nom_cinema')
            ->limit($limit)
            ->get();
    }

    /**
     * Recherche, filtre, trie et pagine tous les cinémas de la base.
     *
     * @param  array{q?: ?string, region?: ?string, pmr?: ?string, tri?: ?string, statut?: ?string}  $filters
     */
    public function searchAndPaginate(array $filters = [], int $perPage = 24): LengthAwarePaginator
    {
        $query = Cinema::query();

        // 1. Recherche par mot-clé (nom, ville, code postal ou rue)
        if (! empty($filters['q'])) {
            $motCle = '%'.trim((string) $filters['q']).'%';
            $query->where(function ($sousRequete) use ($motCle): void {
                $sousRequete->where('nom_cinema', 'like', $motCle)
                    ->orWhere('ville_cinema', 'like', $motCle)
                    ->orWhere('code_postal', 'like', $motCle)
                    ->orWhere('rue_cinema', 'like', $motCle);
            });
        }

        // 2. Filtre par région (les codes postaux des départements de cette région)
        if (! empty($filters['region'])) {
            $nomRegion = trim((string) $filters['region']);
            $regions = Cinema::regionsDepartements();

            if (isset($regions[$nomRegion])) {
                $codesDepartements = $regions[$nomRegion];

                $query->where(function ($sousRequete) use ($codesDepartements): void {
                    foreach ($codesDepartements as $codeDep) {
                        $sousRequete->orWhere('code_postal', 'like', $codeDep.'%');
                    }
                });
            }
        }

        // 3. Filtre d'accessibilité PMR
        if (isset($filters['pmr']) && $filters['pmr'] === 'pmr') {
            $query->where('accessibilite', 'like', '%PMR%');
        }

        // 4. Filtre ouvert / fermé (utilisé dans l'administration)
        if (isset($filters['statut']) && $filters['statut'] === 'ouvert') {
            $query->where('ouvert_ferme', true);
        } elseif (isset($filters['statut']) && $filters['statut'] === 'ferme') {
            $query->where('ouvert_ferme', false);
        }

        // 5. Tri des résultats
        $tri = 'reseau';
        if (! empty($filters['tri'])) {
            $tri = (string) $filters['tri'];
        }

        if ($tri === 'nom') {
            $query->orderBy('nom_cinema');
        } elseif ($tri === 'salles') {
            $query->orderByDesc('nombre_salles')->orderBy('nom_cinema');
        } elseif ($tri === 'ville') {
            $query->orderBy('ville_cinema')->orderBy('nom_cinema');
        } else {
            $query->orderByRaw("CASE WHEN id_cinema LIKE 'cin-%' THEN 0 ELSE 1 END")
                ->orderBy('ville_cinema')
                ->orderBy('nom_cinema');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Retourne les régions françaises ayant des cinémas, triées par nombre décroissant.
     *
     * @return list<array{nom: string, count: int}>
     */
    public function getRegionsAvecCompteur(): array
    {
        $lignes = DB::table('cinema')
            ->selectRaw('SUBSTR(code_postal, 1, 2) as dep_code, COUNT(*) as total')
            ->where('code_postal', '!=', '')
            ->groupByRaw('SUBSTR(code_postal, 1, 2)')
            ->get();

        $regions = Cinema::regionsDepartements();
        $compteursParRegion = [];

        foreach ($regions as $nomRegion => $codesDepartements) {
            $compteursParRegion[$nomRegion] = 0;
        }

        foreach ($lignes as $ligne) {
            $codeDep = (string) $ligne->dep_code;
            $totalDep = (int) $ligne->total;

            foreach ($regions as $nomRegion => $codesDepartements) {
                if (in_array($codeDep, $codesDepartements, true)) {
                    $compteursParRegion[$nomRegion] = $compteursParRegion[$nomRegion] + $totalDep;
                    break;
                }
            }
        }

        arsort($compteursParRegion);

        $resultat = [];
        foreach ($compteursParRegion as $nomRegion => $total) {
            if ($total > 0) {
                $resultat[] = [
                    'nom' => $nomRegion,
                    'count' => $total,
                ];
            }
        }

        return $resultat;
    }

    /**
     * Retourne les départements ayant le plus de cinémas, avec leur compteur.
     *
     * @return list<array{code: string, nom: string, count: int}>
     */
    public function getTopDepartements(int $limit = 12): array
    {
        $lignes = DB::table('cinema')
            ->selectRaw('SUBSTR(code_postal, 1, 2) as dep_code, COUNT(*) as total')
            ->where('code_postal', '!=', '')
            ->groupByRaw('SUBSTR(code_postal, 1, 2)')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        $cinemaModele = new Cinema;
        $resultat = [];

        foreach ($lignes as $ligne) {
            $code = (string) $ligne->dep_code;
            $cinemaModele->code_postal = $code.'000';
            $morceaux = explode(' · ', $cinemaModele->departementLabel());
            $nomDepartement = $morceaux[0];

            $resultat[] = [
                'code' => $code,
                'nom' => $nomDepartement,
                'count' => (int) $ligne->total,
            ];
        }

        return $resultat;
    }

    /**
     * Retourne les villes les plus représentées en base pour le formulaire d'accueil.
     *
     * @return list<string>
     */
    public function getVillesPrincipales(int $limit = 20): array
    {
        return Cinema::query()
            ->select('ville_cinema')
            ->groupBy('ville_cinema')
            ->orderByRaw('COUNT(*) DESC')
            ->orderBy('ville_cinema')
            ->limit($limit)
            ->pluck('ville_cinema')
            ->all();
    }

    /**
     * Retourne un cinéma et la liste de ses salles par son identifiant.
     */
    public function findById(string $idCinema): ?Cinema
    {
        return Cinema::query()->with('salles')->find($idCinema);
    }

    /**
     * Compte le nombre total de cinémas en base.
     */
    public function countAll(): int
    {
        return Cinema::query()->count();
    }

    /**
     * Crée un nouveau cinéma et ses salles associées dans une transaction SQL.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int|string, int|string>  $capacitesSalles
     */
    public function create(array $data, array $capacitesSalles = []): Cinema
    {
        return DB::transaction(function () use ($data, $capacitesSalles): Cinema {
            if (! empty($data['id_cinema'])) {
                $idCinema = (string) $data['id_cinema'];
            } else {
                $idCinema = 'cin-'.Str::lower(Str::random(8));
            }

            if (count($capacitesSalles) > 0) {
                $capacites = array_values($capacitesSalles);
            } else {
                $capacites = [150];
            }

            $cinema = Cinema::query()->create([
                'id_cinema' => $idCinema,
                'nom_cinema' => $data['nom_cinema'],
                'ville_cinema' => $data['ville_cinema'],
                'rue_cinema' => $data['rue_cinema'] ?? null,
                'nombre_salles' => count($capacites),
                'heure_ouverture' => ! empty($data['heure_ouverture']) ? $data['heure_ouverture'] : '10:00',
                'heure_fermeture' => ! empty($data['heure_fermeture']) ? $data['heure_fermeture'] : '23:00',
                'ouvert_ferme' => array_key_exists('ouvert_ferme', $data) ? (bool) $data['ouvert_ferme'] : true,
                'code_postal' => $data['code_postal'] ?? '',
                'presentation_cinema' => $data['presentation_cinema'] ?? null,
                'tel_cinema' => $data['tel_cinema'] ?? null,
                'accessibilite' => ! empty($data['accessibilite']) ? $data['accessibilite'] : 'Accessible PMR',
            ]);

            $numero = 1;
            foreach ($capacites as $nbPlaces) {
                $placesEntier = (int) $nbPlaces;
                if ($placesEntier < 1) {
                    $placesEntier = 1;
                }

                Salle::query()->create([
                    'id_salle' => 'sal-'.Str::lower(Str::random(8)),
                    'id_cinema' => $cinema->id_cinema,
                    'numero_salle' => 'Salle '.$numero,
                    'nbr_places' => $placesEntier,
                ]);
                $numero++;
            }

            $cinemaRecharge = $cinema->fresh('salles');
            if ($cinemaRecharge !== null) {
                return $cinemaRecharge;
            }

            return $cinema;
        });
    }

    /**
     * Met à jour un cinéma et ajuste la capacité de ses salles.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int|string, int|string>  $capacitesSalles
     */
    public function update(Cinema $cinema, array $data, array $capacitesSalles = []): Cinema
    {
        return DB::transaction(function () use ($cinema, $data, $capacitesSalles): Cinema {
            if (count($capacitesSalles) > 0) {
                $nombreSalles = count($capacitesSalles);
            } else {
                $nombreSalles = $cinema->nombre_salles;
            }

            $cinema->update([
                'nom_cinema' => $data['nom_cinema'],
                'ville_cinema' => $data['ville_cinema'],
                'rue_cinema' => $data['rue_cinema'] ?? $cinema->rue_cinema,
                'nombre_salles' => $nombreSalles,
                'heure_ouverture' => $data['heure_ouverture'] ?? $cinema->heure_ouverture,
                'heure_fermeture' => $data['heure_fermeture'] ?? $cinema->heure_fermeture,
                'ouvert_ferme' => (bool) ($data['ouvert_ferme'] ?? false),
                'code_postal' => $data['code_postal'] ?? $cinema->code_postal,
                'presentation_cinema' => $data['presentation_cinema'] ?? $cinema->presentation_cinema,
                'tel_cinema' => $data['tel_cinema'] ?? $cinema->tel_cinema,
                'accessibilite' => $data['accessibilite'] ?? $cinema->accessibilite,
            ]);

            foreach ($capacitesSalles as $cleSalle => $nbPlaces) {
                $placesEntier = (int) $nbPlaces;
                if ($placesEntier < 1) {
                    $placesEntier = 1;
                }

                $salleExistante = Salle::query()
                    ->where('id_cinema', $cinema->id_cinema)
                    ->where('id_salle', (string) $cleSalle)
                    ->first();

                if ($salleExistante !== null) {
                    $salleExistante->update(['nbr_places' => $placesEntier]);
                } else {
                    if (is_numeric($cleSalle)) {
                        $nomSalle = 'Salle '.$cleSalle;
                    } else {
                        $nomSalle = (string) $cleSalle;
                    }

                    Salle::query()->updateOrCreate(
                        ['id_cinema' => $cinema->id_cinema, 'numero_salle' => $nomSalle],
                        ['id_salle' => 'sal-'.Str::lower(Str::random(8)), 'nbr_places' => $placesEntier]
                    );
                }
            }

            $cinemaRecharge = $cinema->fresh('salles');
            if ($cinemaRecharge !== null) {
                return $cinemaRecharge;
            }

            return $cinema;
        });
    }

    /**
     * Supprime un cinéma par son identifiant.
     */
    public function delete(string $idCinema): bool
    {
        $nombreSupprimes = Cinema::query()->where('id_cinema', $idCinema)->delete();

        return $nombreSupprimes > 0;
    }
}
