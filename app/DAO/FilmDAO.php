<?php

namespace App\DAO;

use App\Models\Acteur;
use App\Models\Film;
use App\Models\Realisateur;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FilmDAO
{
    /**
     * Retourne tous les films publiés, triés par date de sortie décroissante.
     *
     * @return Collection<int, Film>
     */
    public function findAllPublished(): Collection
    {
        return Film::query()
            ->where('publie', true)
            ->orderByDesc('date_sortie')
            ->orderBy('titre_film')
            ->get();
    }

    /**
     * Retourne tous les films (y compris brouillons) pour l'administration.
     *
     * @param  array{q?: ?string, genre?: ?string, statut?: ?string}  $filters
     * @return Collection<int, Film>
     */
    public function findAllForAdmin(array $filters = []): Collection
    {
        $query = Film::query()->with(['realisateurs', 'acteurs']);

        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('titre_film', 'like', $term)
                    ->orWhere('genre', 'like', $term)
                    ->orWhereHas('realisateurs', function ($r) use ($term): void {
                        $r->where('nom_real', 'like', $term)->orWhere('pre_real', 'like', $term);
                    });
            });
        }

        if (! empty($filters['genre'])) {
            $query->where('genre', 'like', '%'.$filters['genre'].'%');
        }

        if (($filters['statut'] ?? '') === 'publie') {
            $query->where('publie', true);
        } elseif (($filters['statut'] ?? '') === 'brouillon') {
            $query->where('publie', false);
        }

        return $query->orderByDesc('date_sortie')->orderBy('titre_film')->get();
    }

    /**
     * Recherche et pagine les films publiés selon les filtres du catalogue.
     *
     * @param  array{q?: ?string, genre?: ?string, nationalite?: ?string, restriction?: ?string, langue?: ?string, tri?: ?string}  $filters
     */
    public function searchAndPaginate(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = Film::query()
            ->where('publie', true)
            ->withAvg('avis', 'note_spectateur')
            ->withCount('avis');

        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('titre_film', 'like', $term)
                    ->orWhere('synopsis', 'like', $term)
                    ->orWhere('genre', 'like', $term)
                    ->orWhereHas('realisateurs', function ($r) use ($term): void {
                        $r->where('nom_real', 'like', $term)->orWhere('pre_real', 'like', $term);
                    })
                    ->orWhereHas('acteurs', function ($a) use ($term): void {
                        $a->where('nom_acteur', 'like', $term)->orWhere('pre_acteur', 'like', $term);
                    });
            });
        }

        if (! empty($filters['genre'])) {
            $query->where('genre', 'like', '%'.$filters['genre'].'%');
        }

        if (! empty($filters['nationalite'])) {
            $query->where('nationalite', $filters['nationalite']);
        }

        if (! empty($filters['restriction'])) {
            $query->where('restriction', $filters['restriction']);
        }

        if (! empty($filters['langue'])) {
            $query->where('langue_film', 'like', '%'.$filters['langue'].'%');
        }

        match ($filters['tri'] ?? 'date') {
            'titre' => $query->orderBy('titre_film'),
            'duree' => $query->orderByDesc('duree'),
            'note' => $query->orderByDesc('avis_avg_note_spectateur'),
            default => $query->orderByDesc('date_sortie')->orderBy('titre_film'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Retourne un film avec ses relations (réalisateurs, acteurs, avis, séances).
     */
    public function findByIdWithDetails(string $idFilm): ?Film
    {
        return Film::query()
            ->with(['realisateurs', 'acteurs', 'avis.compte', 'seances.salle.cinema'])
            ->find($idFilm);
    }

    public function findById(string $idFilm): ?Film
    {
        return Film::query()->find($idFilm);
    }

    /**
     * Retourne les valeurs distinctes pour alimenter les listes déroulantes du catalogue.
     *
     * @return array{genres: list<string>, nationalites: list<string>, restrictions: list<string>, langues: list<string>}
     */
    public function getFilterOptions(): array
    {
        $genresRaw = Film::query()->where('publie', true)->whereNotNull('genre')->pluck('genre');
        $genres = [];
        foreach ($genresRaw as $g) {
            foreach (preg_split('/\s*[\/,]\s*/', (string) $g) ?: [] as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $genres[$part] = $part;
                }
            }
        }
        ksort($genres);

        return [
            'genres' => array_values($genres),
            'nationalites' => Film::query()->where('publie', true)->whereNotNull('nationalite')->distinct()->orderBy('nationalite')->pluck('nationalite')->all(),
            'restrictions' => Film::query()->where('publie', true)->whereNotNull('restriction')->distinct()->orderBy('restriction')->pluck('restriction')->all(),
            'langues' => Film::query()->where('publie', true)->whereNotNull('langue_film')->distinct()->orderBy('langue_film')->pluck('langue_film')->all(),
        ];
    }

    public function countPublished(): int
    {
        return Film::query()->where('publie', true)->count();
    }

    /**
     * Crée un film ainsi que ses liens réalisateur/acteurs éventuels.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Film
    {
        return DB::transaction(function () use ($data): Film {
            $film = Film::query()->create([
                'id_film' => $data['id_film'] ?? ('flm-'.Str::lower(Str::random(8))),
                'titre_film' => $data['titre_film'],
                'affiche_film' => $data['affiche_film'] ?? null,
                'date_sortie' => $data['date_sortie'] ?? null,
                'synopsis' => $data['synopsis'] ?? null,
                'genre' => $data['genre'] ?? null,
                'duree' => (int) ($data['duree'] ?? 120),
                'nationalite' => $data['nationalite'] ?? null,
                'restriction' => $data['restriction'] ?? 'Tous publics',
                'langue_film' => $data['langue_film'] ?? 'VF / VOSTFR',
                'publie' => (bool) ($data['publie'] ?? true),
            ]);

            $this->syncRealisateur($film, $data['realisateur_nom'] ?? null);
            $this->syncActeurs($film, $data['acteurs_noms'] ?? null);

            return $film;
        });
    }

    /**
     * Met à jour un film existant.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Film $film, array $data): Film
    {
        return DB::transaction(function () use ($film, $data): Film {
            $film->update([
                'titre_film' => $data['titre_film'],
                'affiche_film' => $data['affiche_film'] ?? $film->affiche_film,
                'date_sortie' => $data['date_sortie'] ?? $film->date_sortie,
                'synopsis' => $data['synopsis'] ?? $film->synopsis,
                'genre' => $data['genre'] ?? $film->genre,
                'duree' => (int) ($data['duree'] ?? $film->duree),
                'nationalite' => $data['nationalite'] ?? $film->nationalite,
                'restriction' => $data['restriction'] ?? $film->restriction,
                'langue_film' => $data['langue_film'] ?? $film->langue_film,
                'publie' => (bool) ($data['publie'] ?? $film->publie),
            ]);

            if (array_key_exists('realisateur_nom', $data)) {
                $this->syncRealisateur($film, $data['realisateur_nom']);
            }

            if (array_key_exists('acteurs_noms', $data)) {
                $this->syncActeurs($film, $data['acteurs_noms']);
            }

            return $film->fresh(['realisateurs', 'acteurs']) ?? $film;
        });
    }

    public function delete(string $idFilm): bool
    {
        return Film::query()->where('id_film', $idFilm)->delete() > 0;
    }

    private function syncRealisateur(Film $film, ?string $nomComplet): void
    {
        $nomComplet = trim((string) $nomComplet);
        if ($nomComplet === '') {
            return;
        }

        $parts = preg_split('/\s+/', $nomComplet, 2) ?: [$nomComplet];
        $prenom = $parts[0];
        $nom = $parts[1] ?? $parts[0];

        $real = Realisateur::query()
            ->where('nom_real', $nom)
            ->where('pre_real', $prenom)
            ->first();

        if (! $real) {
            $real = Realisateur::query()->create([
                'id_real' => 'rea-'.Str::lower(Str::random(8)),
                'nom_real' => $nom,
                'pre_real' => $prenom,
            ]);
        }

        $film->realisateurs()->sync([$real->id_real]);
    }

    private function syncActeurs(Film $film, ?string $acteursCsv): void
    {
        $acteursCsv = trim((string) $acteursCsv);
        if ($acteursCsv === '') {
            return;
        }

        $ids = [];
        foreach (explode(',', $acteursCsv) as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }

            $parts = preg_split('/\s+/', $entry, 2) ?: [$entry];
            $prenom = $parts[0];
            $nom = $parts[1] ?? $parts[0];

            $acteur = Acteur::query()
                ->where('nom_acteur', $nom)
                ->where('pre_acteur', $prenom)
                ->first();

            if (! $acteur) {
                $acteur = Acteur::query()->create([
                    'id_acteur' => 'act-'.Str::lower(Str::random(8)),
                    'nom_acteur' => $nom,
                    'pre_acteur' => $prenom,
                ]);
            }

            $ids[] = $acteur->id_acteur;
        }

        if ($ids !== []) {
            $film->acteurs()->sync($ids);
        }
    }
}
