<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contrôleur de démonstration du FRONT (Lot 2).
 * Les tableaux ci-dessous sont des DONNÉES FICTIVES pour voir les pages.
 * BACK : remplacer par les vrais modèles / DAO. Les clés suivent la règle
 * trigramme (titreFil = titre de la table Film, heureSea = heure de la table Séance...).
 * Dans les vues, $film['titreFil'] devient $film->titreFil avec les vrais modèles.
 */
class PageController extends Controller
{
    /* ---------- Données fictives ---------- */

    private function films(): array
    {
        if (! Schema::hasTable('film') || ! Schema::hasTable('realisateur')) {
            return [];
        }

        $query = DB::table('film')
            ->leftJoin('realisateur', 'realisateur.id_real', '=', 'film.id_real')
            ->leftJoin('avisnote', 'avisnote.id_film', '=', 'film.id_film')
            ->select(
                'film.*',
                'realisateur.nom_real',
                'realisateur.pre_real',
                DB::raw('AVG(avisnote.note_spectateur) as note_moyenne'),
                DB::raw('COUNT(avisnote.id_avis) as nombre_avis'),
            )
            ->groupBy(
                'film.id_film',
                'film.titre_film',
                'film.affiche_film',
                'film.date_sortie',
                'film.synopsis',
                'film.genre',
                'film.duree',
                'film.nationalite',
                'film.restriction',
                'film.langue_film',
                'film.id_real',
                'realisateur.nom_real',
                'realisateur.pre_real',
            )
            ->orderBy('film.id_film');

        $query = $this->applyCatalogueFilters($query);

        return $query->get()->map(function (object $film): array {
            $minutes = (int) $film->duree;
            $hours = intdiv($minutes, 60);
            $remainingMinutes = $minutes % 60;
            $duree = $hours > 0
                ? $hours.'h'.($remainingMinutes > 0 ? str_pad((string) $remainingMinutes, 2, '0', STR_PAD_LEFT) : '')
                : $minutes.' min';

            $directorName = trim(($film->pre_real ?? '').' '.($film->nom_real ?? ''));

            return [
                'idFil' => $film->id_film,
                'titreFil' => $film->titre_film,
                'genreFil' => $film->genre ?? 'Non renseigné',
                'dureeFil' => $duree,
                'restrictionFil' => $film->restriction ?? 'Tout public',
                'c1' => $this->filmColor($film->id_film, 0),
                'c2' => $this->filmColor($film->id_film, 1),
                'afficheFil' => $film->affiche_film,
                'realisateurFil' => $directorName,
                'noteFil' => $film->note_moyenne !== null ? number_format((float) $film->note_moyenne, 1, '.', '') : null,
                'nombreAvisFil' => (int) $film->nombre_avis,
            ];
        })->all();
    }

    private function applyCatalogueFilters($query)
    {
        $search = trim((string) request('q', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('film.titre_film', 'like', '%'.$search.'%')
                    ->orWhere('film.genre', 'like', '%'.$search.'%')
                    ->orWhere('realisateur.nom_real', 'like', '%'.$search.'%')
                    ->orWhere('realisateur.pre_real', 'like', '%'.$search.'%');
            });
        }

        foreach (['genre', 'nationalite', 'restriction', 'langue'] as $field) {
            $value = trim((string) request($field, ''));
            if ($value === '' || str_starts_with($value, 'Toutes') || str_starts_with($value, 'Genre') || str_starts_with($value, 'Restriction') || str_starts_with($value, 'Langue') || str_starts_with($value, 'Nationalité')) {
                continue;
            }

            $column = match ($field) {
                'genre' => 'film.genre',
                'nationalite' => 'film.nationalite',
                'restriction' => 'film.restriction',
                'langue' => 'film.langue_film',
            };
            $query->where($column, 'like', '%'.$value.'%');
        }

        return $query;
    }

    private function filmColor(int $id, int $index): string
    {
        $palettes = [
            ['#e8a84a', '#4a2a1a'],
            ['#c8501e', '#2a1a3a'],
            ['#3a7ab8', '#a82a2a'],
            ['#4a6a4a', '#2a2a1a'],
            ['#1a3a5a', '#0a1a2a'],
        ];

        return $palettes[($id - 1) % count($palettes)][$index];
    }

    private function getCinemas(): array
    {
        if (! Schema::hasTable('cinema') || ! Schema::hasTable('salle')) {
            return [];
        }

        $query = DB::table('cinema')
            ->leftJoin('salle', 'salle.id_cinema', '=', 'cinema.id_cinema')
            ->select(
                'cinema.*',
                DB::raw('COUNT(salle.id_salle) as nombre_salles_reelles'),
            )
            ->groupBy(
                'cinema.id_cinema',
                'cinema.nom_cinema',
                'cinema.ville_cinema',
                'cinema.rue_cinema',
                'cinema.nombre_salles',
                'cinema.heure_ouverture',
                'cinema.heure_fermeture',
                'cinema.ouvert_ferme',
                'cinema.code_postal',
                'cinema.presentation_cinema',
                'cinema.tel_cinema',
                'cinema.accessibilite',
                'cinema.description_accessibilite',
            )
            ->orderBy('cinema.id_cinema');

        $search = trim((string) request('q', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('cinema.nom_cinema', 'like', '%'.$search.'%')
                    ->orWhere('cinema.ville_cinema', 'like', '%'.$search.'%');
            });
        }

        $city = trim((string) request('ville', ''));
        if ($city !== '') {
            $query->where('cinema.ville_cinema', $city);
        }

        return $query->get()->map(function (object $cinema): array {
            $postalCode = $cinema->code_postal ?? '';
            $department = $postalCode !== '' ? substr($postalCode, 0, 2) : 'Non renseigné';

            return [
                'idCin' => $cinema->id_cinema,
                'nomCin' => $cinema->nom_cinema,
                'villeCin' => $cinema->ville_cinema,
                'depCin' => 'Rhône · '.$department,
                'rueCin' => $cinema->rue_cinema ?? '',
                'codePostalCin' => $postalCode,
                'nbSallesCin' => (int) $cinema->nombre_salles_reelles ?: (int) $cinema->nombre_salles,
                'accessibiliteCin' => $cinema->accessibilite
                    ? ($cinema->description_accessibilite ?: 'Accessible PMR')
                    : 'Non accessible PMR',
                'horairesCin' => 'Ouvert '.$this->formatCinemaOpening((bool) $cinema->ouvert_ferme).' · '.substr((string) $cinema->heure_ouverture, 0, 5).' – '.substr((string) $cinema->heure_fermeture, 0, 5),
                'ouvertureCin' => substr((string) $cinema->heure_ouverture, 0, 5),
                'fermetureCin' => substr((string) $cinema->heure_fermeture, 0, 5),
                'ouvertCin' => (bool) $cinema->ouvert_ferme,
                'telCin' => $cinema->tel_cinema,
                'presentationCin' => $cinema->presentation_cinema,
                'c1' => '#6a6a77',
                'c2' => '#2c2c34',
            ];
        })->all();
    }

    private function formatCinemaOpening(bool $isOpen): string
    {
        return $isOpen ? '7j/7' : 'temporairement';
    }

    private function jours(): array
    {
        return [['LUN', 10], ['MAR', 11], ['MER', 12], ['JEU', 13], ['VEN', 14], ['SAM', 15], ['DIM', 16]];
    }

    /** places = capacité de la salle − places déjà réservées pour la séance (calcul fait par le back) */
    private function seance(int $id, string $h, int $salle, int $places): array
    {
        return ['idSea' => $id, 'heureSea' => $h, 'salle' => $salle, 'places' => $places];
    }

    private function getOffres(): array
    {
        return [
            ['idOff' => 1, 'libelleOff' => 'Plein tarif', 'conditionOff' => 'À partir de 26 ans', 'prix' => 11.5, 'defaut' => 0],
            ['idOff' => 2, 'libelleOff' => 'Tarif étudiant', 'conditionOff' => 'Sur présentation de la carte', 'prix' => 8.9, 'defaut' => 0],
            ['idOff' => 3, 'libelleOff' => 'Moins de 14 ans', 'conditionOff' => 'Accompagné d’un adulte', 'prix' => 6.5, 'defaut' => 0],
        ];
    }

    private function commande(): array
    {
        $films = $this->films();
        $places = (array) request()->input('places', []);
        $lignes = [];
        $total = 0;
        foreach ($this->getOffres() as $o) {
            $q = (int) ($places[$o['idOff']] ?? 0);
            if ($q > 0) {
                $lignes[] = ['quantite' => $q, 'libelleOff' => $o['libelleOff'], 'montant' => number_format($q * $o['prix'], 2, ',', ' ')];
                $total += $q * $o['prix'];
            }
        }
        if (! $lignes) { // aucune place envoyée : exemple de démonstration
            $lignes = [['quantite' => 1, 'libelleOff' => 'Plein tarif', 'montant' => '11,50'], ['quantite' => 1, 'libelleOff' => 'Tarif étudiant', 'montant' => '8,90']];
            $total = 20.4;
        }

        return ['idRes' => 1024, 'idSea' => 3, 'titreFil' => $films[0]['titreFil'], 'c1' => $films[0]['c1'], 'c2' => $films[0]['c2'],
            'nomCin' => 'CineForAll Lyon Part-Dieu', 'numeroSal' => 1, 'dateSea' => 'Lundi 10 novembre 2026',
            'heureSea' => '20:30', 'langue' => 'VF', 'lignes' => $lignes, 'total' => number_format($total, 2, ',', ' ')];
    }

    /* ---------- Pages publiques ---------- */

    public function accueil()
    {
        $films = $this->films();
        $cinemas = $this->getCinemas();

        return view('accueil', [
            'films' => $films,
            'cinemas' => array_slice($cinemas, 0, 3),
            'nombreFilms' => count($films),
        ]);
    }

    public function cinemas()
    {
        $cinemas = $this->getCinemas();
        $departements = [];
        foreach ($cinemas as $c) {
            $nom = explode(' · ', $c['depCin'])[0];
            $departements[$nom] = ($departements[$nom] ?? 0) + 1;
        }

        return view('cinemas', ['cinemas' => $cinemas, 'departements' => $departements]);
    }

    public function seances(?int $id = null)
    {
        $cinemas = $this->getCinemas();
        $selectedId = $id ?? ($cinemas[0]['idCin'] ?? null);
        if ($selectedId === null) {
            abort(404);
        }
        $cinema = collect($cinemas)->firstWhere('idCin', $selectedId) ?? abort(404);
        $films = $this->films();
        $programme = [];

        $showtimes = DB::table('seance')
            ->join('salle', 'salle.id_salle', '=', 'seance.id_salle')
            ->join('film_seance', 'film_seance.id_seance', '=', 'seance.id_seance')
            ->join('film', 'film.id_film', '=', 'film_seance.id_film')
            ->where('salle.id_cinema', $selectedId)
            ->select('seance.*', 'salle.numero_salle', 'film.id_film')
            ->orderBy('seance.heure_seance')
            ->get();

        foreach ($showtimes->groupBy('id_film') as $filmId => $sessions) {
            $film = collect($films)->firstWhere('idFil', (int) $filmId);
            if ($film === null) {
                continue;
            }
            $programme[] = [
                'film' => $film,
                'versions' => ['VF' => $sessions->map(function (object $session): array {
                    preg_match('/Salle\s+(\\d+)/', (string) $session->numero_salle, $match);

                    return $this->seance(
                        (int) $session->id_seance,
                        substr((string) $session->heure_seance, 0, 5),
                        (int) ($match[1] ?? 1),
                        (int) $session->places_disponibles,
                    );
                })->all()],
            ];
        }

        return view('seances', ['cinema' => $cinema, 'cinemas' => $cinemas, 'jours' => $this->jours(), 'programme' => $programme]);
    }

    public function catalogue()
    {
        return view('catalogue', ['films' => $this->films()]);
    }

    public function film(int $id)
    {
        $film = collect($this->films())->firstWhere('idFil', $id) ?? abort(404);
        $record = DB::table('film')
            ->leftJoin('realisateur', 'realisateur.id_real', '=', 'film.id_real')
            ->where('film.id_film', $id)
            ->select('film.*', 'realisateur.*')
            ->first();

        $directorName = trim((($record->pre_real ?? '').' '.($record->nom_real ?? '')));
        $initials = collect(preg_split('/\s+/', $directorName))->filter()->map(fn (string $part): string => mb_substr($part, 0, 1))->implode('');

        $actors = DB::table('film_acteur')
            ->join('acteur', 'acteur.id_acteur', '=', 'film_acteur.id_acteur')
            ->where('film_acteur.id_film', $id)
            ->get()
            ->map(function (object $actor, int $index): array {
                $name = trim($actor->pre_acteur.' '.$actor->nom_acteur);

                return [
                    'initiales' => collect(preg_split('/\s+/', $name))->filter()->map(fn (string $part): string => mb_substr($part, 0, 1))->implode(''),
                    'nom' => $name,
                    'role' => 'Distribution',
                    'c1' => $this->filmColor($index + 1, 0),
                    'c2' => $this->filmColor($index + 1, 1),
                ];
            })->all();

        $film += [
            'dateSortieFil' => $record->date_sortie ? date('d/m/Y', strtotime($record->date_sortie)) : '',
            'nationaliteFil' => $record->nationalite ?? '',
            'langueFil' => $record->langue_film ?? '',
            'synopsisFil' => $record->synopsis ?? '',
            'realisateur' => [
                'initiales' => $initials,
                'nom' => $directorName,
                'bio' => trim(($record->presentation_real ?? '').($record->prochaine_sortie_real ? ' · Prochaine sortie : '.$record->prochaine_sortie_real : '')),
            ],
            'acteurs' => $actors,
        ];

        $showtimes = DB::table('seance')
            ->join('film_seance', 'film_seance.id_seance', '=', 'seance.id_seance')
            ->join('salle', 'salle.id_salle', '=', 'seance.id_salle')
            ->where('film_seance.id_film', $id)
            ->select('seance.*', 'salle.numero_salle')
            ->orderBy('seance.heure_seance')
            ->get();
        $versions = ['VF' => $showtimes->map(function (object $session): array {
            preg_match('/Salle\s+(\\d+)/', (string) $session->numero_salle, $match);

            return $this->seance((int) $session->id_seance, substr((string) $session->heure_seance, 0, 5), (int) ($match[1] ?? 1), (int) $session->places_disponibles);
        })->all()];
        if ($versions['VF'] === []) {
            $versions = ['VF' => []];
        }

        $avis = DB::table('avisnote')
            ->where('id_film', $id)
            ->orderByDesc('date_avis')
            ->get()
            ->map(function (object $review): array {
                return [
                    'initiales' => 'SP',
                    'nom' => 'Spectateur',
                    'dateAvi' => date('d/m/Y', strtotime($review->date_avis)),
                    'noteAvi' => number_format((float) $review->note_spectateur, 1, ',', '.'),
                    'avisAvi' => $review->avis_spectateur ?? '',
                ];
            })->all();

        return view('film', ['film' => $film, 'jours' => $this->jours(), 'versions' => $versions, 'avis' => $avis]);
    }

    public function offres()
    {
        return view('offres', ['offres' => $this->getOffres()]);
    }

    /* ---------- Réservation ---------- */

    public function reservation(int $id)
    {
        $f = $this->films()[0];
        $seance = ['idSea' => $id, 'idCin' => 9, 'titreFil' => $f['titreFil'], 'dureeFil' => $f['dureeFil'], 'c1' => $f['c1'], 'c2' => $f['c2'],
            'dateSea' => 'Lundi 10 novembre 2026', 'heureSea' => '20:30', 'langue' => 'VF',
            'nomCin' => 'CineForAll Lyon Part-Dieu', 'numeroSal' => 1, 'placesDisponiblesSea' => 12];

        return view('reservation', ['seance' => $seance, 'offres' => $this->getOffres(), 'connecte' => true]);
    }

    public function commandeRecap()
    {
        return view('commande', ['commande' => $this->commande(), 'connecte' => true]);
    }

    public function confirmation()
    {
        return view('confirmation', ['commande' => $this->commande(), 'connecte' => true]);
    }

    /* ---------- Compte ---------- */

    public function connexion()
    {
        return view('connexion');
    }

    public function inscription()
    {
        return view('inscription');
    }

    public function compte()
    {
        $compte = ['prenom' => 'Léa', 'nom' => 'Dupont', 'mail' => 'lea.dupont@email.fr', 'portable' => '06 00 00 00 00', 'adresse' => '12 rue de la République, 69003 Lyon'];
        $reservations = [
            ['idRes' => 1024, 'titreFil' => 'Dune : Troisième partie', 'nomCin' => 'CineForAll Lyon Part-Dieu', 'dateSea' => '10/11/2026', 'heureSea' => '20:30', 'places' => 2, 'avenir' => true],
            ['idRes' => 1011, 'titreFil' => 'I Play Rocky', 'nomCin' => 'CineForAll Grenoble Europole', 'dateSea' => '02/11/2026', 'heureSea' => '17:30', 'places' => 1, 'avenir' => false],
        ];

        return view('compte', ['compte' => $compte, 'reservations' => $reservations, 'connecte' => true]);
    }

    /* ---------- Administration (rôle Admin) ---------- */

    public function adminFilms()
    {
        $films = array_map(fn ($f) => $f + ['dateSortieFil' => '18/12/2026', 'publie' => true], array_slice($this->films(), 0, 5));
        $films[4]['publie'] = false;

        return view('admin.films', ['films' => $films, 'admin' => true]);
    }

    public function adminFilmForm(?int $id = null)
    {
        $f = null;
        if ($id !== null) {
            $f = ($this->films()[$id - 1] ?? abort(404)) + [
                'dateSortieIso' => '2026-12-18', 'nationaliteFil' => 'Américaine', 'langueFil' => 'VF · VOSTFR',
                'realisateur' => 'Prénom Nom', 'acteurs' => ['Acteur Un', 'Acteur Deux', 'Acteur Trois'],
                'synopsisFil' => 'Synopsis actuel du film (texte existant pré-rempli).',
            ];
        }

        return view('admin.film-form', ['f' => $f ?? [], 'modifier' => $id !== null, 'admin' => true]);
    }

    public function adminCinemas()
    {
        return view('admin.cinemas', ['cinemas' => $this->getCinemas(), 'admin' => true]);
    }

    public function adminCinemaForm(int $id)
    {
        $c = collect($this->getCinemas())->firstWhere('idCin', $id) ?? abort(404);
        $salles = DB::table('salle')
            ->where('id_cinema', $id)
            ->orderBy('id_salle')
            ->get()
            ->map(function (object $room): array {
                preg_match('/(\d+)/', (string) $room->numero_salle, $match);

                return [
                    'numeroSal' => (int) ($match[1] ?? $room->id_salle),
                    'capaciteSal' => (int) $room->nbr_places,
                ];
            })->all();

        return view('admin.cinema-form', ['c' => $c, 'salles' => $salles, 'admin' => true]);
    }
}
