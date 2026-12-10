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
     * Retourne tous les films publiés, triés du plus récent au plus ancien.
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
     * Retourne tous les films (publiés et brouillons) pour la page d'administration.
     *
     * @param  array{q?: ?string, genre?: ?string, statut?: ?string}  $filters
     * @return Collection<int, Film>
     */
    public function findAllForAdmin(array $filters = []): Collection
    {
        $query = Film::query()->with(['realisateurs', 'acteurs']);

        if (! empty($filters['q'])) {
            $motCle = '%'.trim((string) $filters['q']).'%';
            $query->where(function ($sousRequete) use ($motCle): void {
                $sousRequete->where('titre_film', 'like', $motCle)
                    ->orWhere('genre', 'like', $motCle)
                    ->orWhereHas('realisateurs', function ($reqReal) use ($motCle): void {
                        $reqReal->where('nom_real', 'like', $motCle)
                            ->orWhere('pre_real', 'like', $motCle);
                    });
            });
        }

        if (! empty($filters['genre'])) {
            $query->where('genre', 'like', '%'.$filters['genre'].'%');
        }

        $statut = '';
        if (isset($filters['statut'])) {
            $statut = (string) $filters['statut'];
        }

        if ($statut === 'publie') {
            $query->where('publie', true);
        } elseif ($statut === 'brouillon') {
            $query->where('publie', false);
        }

        return $query->orderByDesc('date_sortie')->orderBy('titre_film')->get();
    }

    /**
     * Recherche, filtre, trie et pagine les films publiés pour le catalogue public.
     *
     * @param  array{q?: ?string, genre?: ?string, nationalite?: ?string, restriction?: ?string, langue?: ?string, tri?: ?string}  $filters
     */
    public function searchAndPaginate(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = Film::query()
            ->where('publie', true)
            ->withAvg('avis', 'note_spectateur')
            ->withCount('avis');

        // 1. Recherche par mot-clé (titre, synopsis, genre, réalisateur ou acteur)
        if (! empty($filters['q'])) {
            $motCle = '%'.trim((string) $filters['q']).'%';
            $query->where(function ($sousRequete) use ($motCle): void {
                $sousRequete->where('titre_film', 'like', $motCle)
                    ->orWhere('synopsis', 'like', $motCle)
                    ->orWhere('genre', 'like', $motCle)
                    ->orWhereHas('realisateurs', function ($reqReal) use ($motCle): void {
                        $reqReal->where('nom_real', 'like', $motCle)
                            ->orWhere('pre_real', 'like', $motCle);
                    })
                    ->orWhereHas('acteurs', function ($reqActeur) use ($motCle): void {
                        $reqActeur->where('nom_acteur', 'like', $motCle)
                            ->orWhere('pre_acteur', 'like', $motCle);
                    });
            });
        }

        // 2. Filtres exacts / partiels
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

        // 3. Tri des résultats
        $tri = 'date';
        if (! empty($filters['tri'])) {
            $tri = (string) $filters['tri'];
        }

        if ($tri === 'titre') {
            $query->orderBy('titre_film');
        } elseif ($tri === 'duree') {
            $query->orderByDesc('duree');
        } elseif ($tri === 'note') {
            $query->orderByDesc('avis_avg_note_spectateur');
        } else {
            $query->orderByDesc('date_sortie')->orderBy('titre_film');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Retourne un film avec toutes ses relations (réalisateurs, acteurs, avis, séances).
     */
    public function findByIdWithDetails(string $idFilm): ?Film
    {
        return Film::query()
            ->with(['realisateurs', 'acteurs', 'avis.compte', 'seances.salle.cinema'])
            ->find($idFilm);
    }

    /**
     * Retourne un film simple par son identifiant.
     */
    public function findById(string $idFilm): ?Film
    {
        return Film::query()->find($idFilm);
    }

    /**
     * Retourne les listes de genres, nationalités, restrictions et langues présentes en base.
     *
     * @return array{genres: list<string>, nationalites: list<string>, restrictions: list<string>, langues: list<string>}
     */
    public function getFilterOptions(): array
    {
        $genresBruts = Film::query()
            ->where('publie', true)
            ->whereNotNull('genre')
            ->pluck('genre');

        $genresUniques = [];
        foreach ($genresBruts as $genreChaine) {
            $morceaux = preg_split('/\s*[\/,]\s*/', (string) $genreChaine);
            if ($morceaux === false) {
                $morceaux = [];
            }

            foreach ($morceaux as $morceau) {
                $morceau = trim($morceau);
                if ($morceau !== '') {
                    $genresUniques[$morceau] = $morceau;
                }
            }
        }
        ksort($genresUniques);

        $nationalites = Film::query()
            ->where('publie', true)
            ->whereNotNull('nationalite')
            ->distinct()
            ->orderBy('nationalite')
            ->pluck('nationalite')
            ->all();

        $restrictions = Film::query()
            ->where('publie', true)
            ->whereNotNull('restriction')
            ->distinct()
            ->orderBy('restriction')
            ->pluck('restriction')
            ->all();

        $langues = Film::query()
            ->where('publie', true)
            ->whereNotNull('langue_film')
            ->distinct()
            ->orderBy('langue_film')
            ->pluck('langue_film')
            ->all();

        return [
            'genres' => array_values($genresUniques),
            'nationalites' => $nationalites,
            'restrictions' => $restrictions,
            'langues' => $langues,
        ];
    }

    /**
     * Compte le nombre total de films publiés.
     */
    public function countPublished(): int
    {
        return Film::query()->where('publie', true)->count();
    }

    /**
     * Crée un nouveau film en base et associe son réalisateur et ses acteurs.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Film
    {
        return DB::transaction(function () use ($data): Film {
            if (! empty($data['id_film'])) {
                $idFilm = (string) $data['id_film'];
            } else {
                $idFilm = 'flm-'.Str::lower(Str::random(8));
            }

            $duree = 120;
            if (isset($data['duree'])) {
                $duree = (int) $data['duree'];
            }

            $restriction = 'Tous publics';
            if (! empty($data['restriction'])) {
                $restriction = (string) $data['restriction'];
            }

            $langue = 'VF / VOSTFR';
            if (! empty($data['langue_film'])) {
                $langue = (string) $data['langue_film'];
            }

            $publie = true;
            if (array_key_exists('publie', $data)) {
                $publie = (bool) $data['publie'];
            }

            $film = Film::query()->create([
                'id_film' => $idFilm,
                'titre_film' => $data['titre_film'],
                'affiche_film' => $data['affiche_film'] ?? null,
                'date_sortie' => $data['date_sortie'] ?? null,
                'synopsis' => $data['synopsis'] ?? null,
                'genre' => $data['genre'] ?? null,
                'duree' => $duree,
                'nationalite' => $data['nationalite'] ?? null,
                'restriction' => $restriction,
                'langue_film' => $langue,
                'publie' => $publie,
            ]);

            if (! empty($data['realisateur_nom'])) {
                $this->syncRealisateur($film, (string) $data['realisateur_nom']);
            }

            if (! empty($data['acteurs_noms'])) {
                $this->syncActeurs($film, (string) $data['acteurs_noms']);
            }

            return $film;
        });
    }

    /**
     * Met à jour les informations d'un film existant.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Film $film, array $data): Film
    {
        return DB::transaction(function () use ($film, $data): Film {
            $film->update([
                'titre_film' => $data['titre_film'],
                'affiche_film' => array_key_exists('affiche_film', $data) ? $data['affiche_film'] : $film->affiche_film,
                'date_sortie' => array_key_exists('date_sortie', $data) ? $data['date_sortie'] : $film->date_sortie,
                'synopsis' => array_key_exists('synopsis', $data) ? $data['synopsis'] : $film->synopsis,
                'genre' => array_key_exists('genre', $data) ? $data['genre'] : $film->genre,
                'duree' => isset($data['duree']) ? (int) $data['duree'] : $film->duree,
                'nationalite' => array_key_exists('nationalite', $data) ? $data['nationalite'] : $film->nationalite,
                'restriction' => array_key_exists('restriction', $data) ? $data['restriction'] : $film->restriction,
                'langue_film' => array_key_exists('langue_film', $data) ? $data['langue_film'] : $film->langue_film,
                'publie' => array_key_exists('publie', $data) ? (bool) $data['publie'] : $film->publie,
            ]);

            if (array_key_exists('realisateur_nom', $data)) {
                $this->syncRealisateur($film, $data['realisateur_nom']);
            }

            if (array_key_exists('acteurs_noms', $data)) {
                $this->syncActeurs($film, $data['acteurs_noms']);
            }

            $filmRecharge = $film->fresh(['realisateurs', 'acteurs']);
            if ($filmRecharge !== null) {
                return $filmRecharge;
            }

            return $film;
        });
    }

    /**
     * Supprime un film par son identifiant.
     */
    public function delete(string $idFilm): bool
    {
        $nombreSupprimes = Film::query()->where('id_film', $idFilm)->delete();

        return $nombreSupprimes > 0;
    }

    /**
     * Associe un réalisateur au film (et le crée s'il n'existe pas encore en base).
     */
    private function syncRealisateur(Film $film, ?string $nomComplet): void
    {
        $nomComplet = trim((string) $nomComplet);
        if ($nomComplet === '') {
            return;
        }

        $mots = preg_split('/\s+/', $nomComplet, 2);
        if ($mots === false || count($mots) === 0) {
            return;
        }

        $prenom = $mots[0];
        if (isset($mots[1])) {
            $nom = $mots[1];
        } else {
            $nom = $mots[0];
        }

        $realisateur = Realisateur::query()
            ->where('nom_real', $nom)
            ->where('pre_real', $prenom)
            ->first();

        if ($realisateur === null) {
            $realisateur = Realisateur::query()->create([
                'id_real' => 'rea-'.Str::lower(Str::random(8)),
                'nom_real' => $nom,
                'pre_real' => $prenom,
            ]);
        }

        $film->realisateurs()->sync([$realisateur->id_real]);
    }

    /**
     * Associe une liste d'acteurs (séparés par des virgules) au film.
     */
    private function syncActeurs(Film $film, ?string $acteursCsv): void
    {
        $acteursCsv = trim((string) $acteursCsv);
        if ($acteursCsv === '') {
            return;
        }

        $listeIds = [];
        $noms = explode(',', $acteursCsv);

        foreach ($noms as $entree) {
            $entree = trim($entree);
            if ($entree === '') {
                continue;
            }

            $mots = preg_split('/\s+/', $entree, 2);
            if ($mots === false || count($mots) === 0) {
                continue;
            }

            $prenom = $mots[0];
            if (isset($mots[1])) {
                $nom = $mots[1];
            } else {
                $nom = $mots[0];
            }

            $acteur = Acteur::query()
                ->where('nom_acteur', $nom)
                ->where('pre_acteur', $prenom)
                ->first();

            if ($acteur === null) {
                $acteur = Acteur::query()->create([
                    'id_acteur' => 'act-'.Str::lower(Str::random(8)),
                    'nom_acteur' => $nom,
                    'pre_acteur' => $prenom,
                ]);
            }

            $listeIds[] = $acteur->id_acteur;
        }

        if (count($listeIds) > 0) {
            $film->acteurs()->sync($listeIds);
        }
    }
}
