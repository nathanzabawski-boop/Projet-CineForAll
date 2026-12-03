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
     * Retourne les cinémas mis en avant sur l'accueil (réseau CineForAll Rhône-Alpes en priorité).
     *
     * @return Collection<int, Cinema>
     */
    public function findFeatured(int $limit = 3): Collection
    {
        $featured = Cinema::query()
            ->whereIn('id_cinema', ['cin-0001', 'cin-0002', 'cin-0003'])
            ->orderBy('id_cinema')
            ->get();

        if ($featured->count() < $limit) {
            return Cinema::query()->orderBy('nom_cinema')->limit($limit)->get();
        }

        return $featured;
    }

    /**
     * Retourne les cinémas CineForAll principaux pour les sélecteurs rapides.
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
     * Recherche et pagine tous les cinémas (les 12 CineForAll + les 2 060 cinémas de France).
     *
     * @param  array{q?: ?string, departement?: ?string, pmr?: ?string, tri?: ?string, statut?: ?string}  $filters
     */
    public function searchAndPaginate(array $filters = [], int $perPage = 24): LengthAwarePaginator
    {
        $query = Cinema::query();

        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('nom_cinema', 'like', $term)
                    ->orWhere('ville_cinema', 'like', $term)
                    ->orWhere('code_postal', 'like', $term)
                    ->orWhere('rue_cinema', 'like', $term);
            });
        }

        if (! empty($filters['departement'])) {
            $dep = trim($filters['departement']);
            $query->where('code_postal', 'like', $dep.'%');
        }

        if (($filters['pmr'] ?? '') === 'pmr') {
            $query->where('accessibilite', 'like', '%PMR%');
        }

        if (($filters['statut'] ?? '') === 'ouvert') {
            $query->where('ouvert_ferme', true);
        } elseif (($filters['statut'] ?? '') === 'ferme') {
            $query->where('ouvert_ferme', false);
        }

        match ($filters['tri'] ?? 'reseau') {
            'nom' => $query->orderBy('nom_cinema'),
            'salles' => $query->orderByDesc('nombre_salles')->orderBy('nom_cinema'),
            'ville' => $query->orderBy('ville_cinema')->orderBy('nom_cinema'),
            default => $query->orderByRaw("CASE WHEN id_cinema LIKE 'cin-%' THEN 0 ELSE 1 END")
                ->orderBy('ville_cinema')
                ->orderBy('nom_cinema'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Retourne les départements les plus représentés avec leur nombre de cinémas.
     *
     * @return list<array{code: string, nom: string, count: int}>
     */
    public function getTopDepartements(int $limit = 12): array
    {
        $rows = DB::table('cinema')
            ->selectRaw('SUBSTR(code_postal, 1, 2) as dep_code, COUNT(*) as total')
            ->where('code_postal', '!=', '')
            ->groupByRaw('SUBSTR(code_postal, 1, 2)')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        $helper = new Cinema;
        $result = [];

        foreach ($rows as $row) {
            $code = (string) $row->dep_code;
            $helper->code_postal = $code.'000';
            $label = explode(' · ', $helper->departementLabel())[0];
            $result[] = [
                'code' => $code,
                'nom' => $label,
                'count' => (int) $row->total,
            ];
        }

        return $result;
    }

    /**
     * Retourne les principales villes présentes en base pour la recherche de l'accueil.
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

    public function findById(string $idCinema): ?Cinema
    {
        return Cinema::query()->with('salles')->find($idCinema);
    }

    public function countAll(): int
    {
        return Cinema::query()->count();
    }

    /**
     * Crée un cinéma et ses salles associées.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int|string, int|string>  $capacitesSalles
     */
    public function create(array $data, array $capacitesSalles = []): Cinema
    {
        return DB::transaction(function () use ($data, $capacitesSalles): Cinema {
            $id = $data['id_cinema'] ?? ('cin-'.Str::lower(Str::random(8)));
            $capacites = $capacitesSalles !== [] ? array_values($capacitesSalles) : [150];

            $cinema = Cinema::query()->create([
                'id_cinema' => $id,
                'nom_cinema' => $data['nom_cinema'],
                'ville_cinema' => $data['ville_cinema'],
                'rue_cinema' => $data['rue_cinema'] ?? null,
                'nombre_salles' => count($capacites),
                'heure_ouverture' => $data['heure_ouverture'] ?? '10:00',
                'heure_fermeture' => $data['heure_fermeture'] ?? '23:00',
                'ouvert_ferme' => (bool) ($data['ouvert_ferme'] ?? true),
                'code_postal' => $data['code_postal'] ?? '',
                'presentation_cinema' => $data['presentation_cinema'] ?? null,
                'tel_cinema' => $data['tel_cinema'] ?? null,
                'accessibilite' => $data['accessibilite'] ?? 'Accessible PMR',
            ]);

            foreach ($capacites as $index => $places) {
                Salle::query()->create([
                    'id_salle' => 'sal-'.Str::lower(Str::random(8)),
                    'id_cinema' => $cinema->id_cinema,
                    'numero_salle' => 'Salle '.($index + 1),
                    'nbr_places' => max(1, (int) $places),
                ]);
            }

            return $cinema->fresh('salles') ?? $cinema;
        });
    }

    /**
     * Met à jour un cinéma et synchronise ses salles.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int|string, int|string>  $capacitesSalles
     */
    public function update(Cinema $cinema, array $data, array $capacitesSalles = []): Cinema
    {
        return DB::transaction(function () use ($cinema, $data, $capacitesSalles): Cinema {
            $nbSalles = $capacitesSalles !== [] ? count($capacitesSalles) : $cinema->nombre_salles;

            $cinema->update([
                'nom_cinema' => $data['nom_cinema'],
                'ville_cinema' => $data['ville_cinema'],
                'rue_cinema' => $data['rue_cinema'] ?? $cinema->rue_cinema,
                'nombre_salles' => $nbSalles,
                'heure_ouverture' => $data['heure_ouverture'] ?? $cinema->heure_ouverture,
                'heure_fermeture' => $data['heure_fermeture'] ?? $cinema->heure_fermeture,
                'ouvert_ferme' => (bool) ($data['ouvert_ferme'] ?? false),
                'code_postal' => $data['code_postal'] ?? $cinema->code_postal,
                'presentation_cinema' => $data['presentation_cinema'] ?? $cinema->presentation_cinema,
                'tel_cinema' => $data['tel_cinema'] ?? $cinema->tel_cinema,
                'accessibilite' => $data['accessibilite'] ?? $cinema->accessibilite,
            ]);

            if ($capacitesSalles !== []) {
                foreach ($capacitesSalles as $salleKey => $places) {
                    $placesInt = max(1, (int) $places);
                    $existing = Salle::query()
                        ->where('id_cinema', $cinema->id_cinema)
                        ->where('id_salle', (string) $salleKey)
                        ->first();

                    if ($existing) {
                        $existing->update(['nbr_places' => $placesInt]);
                    } else {
                        $numero = is_numeric($salleKey) ? 'Salle '.$salleKey : (string) $salleKey;
                        Salle::query()->updateOrCreate(
                            ['id_cinema' => $cinema->id_cinema, 'numero_salle' => $numero],
                            ['id_salle' => 'sal-'.Str::lower(Str::random(8)), 'nbr_places' => $placesInt]
                        );
                    }
                }
            }

            return $cinema->fresh('salles') ?? $cinema;
        });
    }

    public function delete(string $idCinema): bool
    {
        return Cinema::query()->where('id_cinema', $idCinema)->delete() > 0;
    }
}
