<?php

namespace App\Http\Controllers;

use App\DAO\AvisDAO;
use App\DAO\CinemaDAO;
use App\DAO\CompteDAO;
use App\DAO\FilmDAO;
use App\DAO\OffreDAO;
use App\DAO\ReservationDAO;
use App\DAO\SeanceDAO;
use App\Models\Cinema;
use App\Models\Compte;
use App\Models\Film;
use App\Models\Seance;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PageController extends Controller
{
    public function __construct(
        private readonly FilmDAO $filmDAO,
        private readonly CinemaDAO $cinemaDAO,
        private readonly SeanceDAO $seanceDAO,
        private readonly OffreDAO $offreDAO,
        private readonly ReservationDAO $reservationDAO,
        private readonly AvisDAO $avisDAO,
        private readonly CompteDAO $compteDAO,
    ) {}

    public function accueil(): View
    {
        $films = $this->filmDAO->findAllPublished()
            ->map(fn (Film $film): array => $this->formatFilmCard($film))
            ->all();

        $cinemas = $this->cinemaDAO->findFeatured(3)
            ->map(fn (Cinema $cinema): array => $this->formatCinemaCard($cinema))
            ->all();

        $villes = $this->cinemaDAO->getVillesPrincipales(25);

        return view('accueil', [
            'films' => $films,
            'cinemas' => $cinemas,
            'villes' => $villes,
            'totalCinemas' => $this->cinemaDAO->countAll(),
        ]);
    }

    public function catalogue(Request $request): View
    {
        $filters = [
            'q' => $request->query('q'),
            'genre' => $request->query('genre'),
            'nationalite' => $request->query('nationalite'),
            'restriction' => $request->query('restriction'),
            'langue' => $request->query('langue'),
            'tri' => $request->query('tri'),
        ];

        $paginator = $this->filmDAO->searchAndPaginate($filters, 12);
        $films = collect($paginator->items())
            ->map(fn (Film $film): array => $this->formatFilmCard($film))
            ->all();

        return view('catalogue', [
            'films' => $films,
            'paginator' => $paginator,
            'totalFilms' => $this->filmDAO->countPublished(),
            'options' => $this->filmDAO->getFilterOptions(),
            'filters' => $filters,
        ]);
    }

    public function cinemas(Request $request): View
    {
        $filters = [
            'q' => $request->query('q') ?: $request->query('ville'),
            'departement' => $request->query('departement'),
            'pmr' => $request->query('pmr'),
            'tri' => $request->query('tri'),
        ];

        $paginator = $this->cinemaDAO->searchAndPaginate($filters, 24);
        $cinemas = collect($paginator->items())
            ->map(fn (Cinema $cinema): array => $this->formatCinemaCard($cinema))
            ->all();

        return view('cinemas', [
            'cinemas' => $cinemas,
            'paginator' => $paginator,
            'totalCinemas' => $this->cinemaDAO->countAll(),
            'departements' => $this->cinemaDAO->getTopDepartements(12),
            'filters' => $filters,
        ]);
    }

    public function seances(Request $request, ?string $id = null): View
    {
        $cinemaId = $id ?: ($request->query('cinema') ?: 'cin-0001');
        $cinemaModel = $this->cinemaDAO->findById($cinemaId)
            ?? $this->cinemaDAO->findNetworkCinemas(1)->first()
            ?? abort(404);

        $cinemasList = $this->cinemaDAO->findNetworkCinemas(40);
        if (! $cinemasList->contains('id_cinema', $cinemaModel->id_cinema)) {
            $cinemasList->prepend($cinemaModel);
        }

        $dates = $this->seanceDAO->getDatesDisponibles($cinemaModel->id_cinema);
        $selectedDate = $request->query('date') ?: null;
        $selectedVersion = $request->query('version') ?: null;

        $seancesModels = $this->seanceDAO->findByCinema($cinemaModel->id_cinema, $selectedDate, $selectedVersion);

        $programmeParFilm = [];
        foreach ($seancesModels as $seance) {
            if (! $seance->film) {
                continue;
            }
            $filmId = $seance->film->id_film;
            if (! isset($programmeParFilm[$filmId])) {
                $programmeParFilm[$filmId] = [
                    'film' => $this->formatFilmCard($seance->film),
                    'versions' => [],
                ];
            }
            $version = $seance->version ?: 'VF';
            $programmeParFilm[$filmId]['versions'][$version][] = [
                'idSea' => $seance->id_seance,
                'heureSea' => $seance->heure_seance,
                'dateSea' => $seance->date_seance ? $seance->date_seance->format('d/m/Y') : '',
                'salle' => $seance->salle?->numero_salle ?? 'Salle 1',
                'places' => $seance->nbr_places_disponibles,
            ];
        }

        return view('seances', [
            'cinema' => $this->formatCinemaCard($cinemaModel),
            'cinemas' => $cinemasList->map(fn (Cinema $c): array => $this->formatCinemaCard($c))->all(),
            'jours' => $this->formatJours($dates),
            'selectedDate' => $selectedDate,
            'selectedVersion' => $selectedVersion,
            'programme' => array_values($programmeParFilm),
        ]);
    }

    public function film(Request $request, string $id): View
    {
        $filmModel = $this->filmDAO->findByIdWithDetails($id) ?? abort(404);
        $base = $this->formatFilmCard($filmModel);

        $realisateur = $filmModel->realisateurs->first();
        $realBioParts = [];
        if ($realisateur?->date_naissance_real) {
            $realBioParts[] = 'Né en '.$realisateur->date_naissance_real->format('Y');
        }
        if ($realisateur?->presentation_real) {
            $realBioParts[] = $realisateur->presentation_real;
        }
        if ($realisateur?->prochaine_sortie_real) {
            $realBioParts[] = 'Prochaine sortie : '.$realisateur->prochaine_sortie_real;
        }

        $actorColors = [
            ['#7a3a8a', '#e8a84a'],
            ['#3a5a3a', '#e8a84a'],
            ['#8a3a1a', '#d8a84a'],
            ['#2a6a4a', '#c85a2a'],
        ];

        $acteurs = [];
        foreach ($filmModel->acteurs->values() as $idx => $acteur) {
            $col = $actorColors[$idx % count($actorColors)];
            $acteurs[] = [
                'initiales' => $acteur->initiales(),
                'nom' => $acteur->nomComplet(),
                'role' => $acteur->pays_acteur ?: 'Distribution',
                'c1' => $col[0],
                'c2' => $col[1],
            ];
        }

        $film = $base + [
            'dateSortieFil' => $filmModel->date_sortie
                ? $this->formatDateFr($filmModel->date_sortie)
                : 'À venir',
            'nationaliteFil' => $filmModel->nationalite ?: 'Non précisée',
            'langueFil' => $filmModel->langue_film ?: 'VF / VOSTFR',
            'synopsisFil' => $filmModel->synopsis ?: 'Aucun synopsis renseigné pour ce film.',
            'realisateur' => [
                'initiales' => $realisateur ? $realisateur->initiales() : 'NR',
                'nom' => $realisateur ? $realisateur->nomComplet() : 'Réalisateur non renseigné',
                'bio' => $realBioParts !== [] ? implode(' · ', $realBioParts) : 'Information non renseignée.',
            ],
            'acteurs' => $acteurs,
        ];

        $selectedCinema = $request->query('cinema') ?: null;
        $selectedDate = $request->query('date') ?: null;
        $seances = $this->seanceDAO->findByFilm($filmModel->id_film, $selectedCinema, $selectedDate);
        $dates = $this->seanceDAO->getDatesDisponibles($selectedCinema, $filmModel->id_film);

        $versions = [];
        $cinemasDisponibles = [];
        foreach ($filmModel->seances as $s) {
            if ($s->salle?->cinema) {
                $cinemasDisponibles[$s->salle->cinema->id_cinema] = $s->salle->cinema->nom_cinema;
            }
        }

        foreach ($seances as $s) {
            $v = $s->version ?: 'VF';
            $versions[$v][] = [
                'idSea' => $s->id_seance,
                'heureSea' => $s->heure_seance,
                'salle' => $s->salle?->numero_salle ?? 'Salle 1',
                'cinema' => $s->salle?->cinema?->nom_cinema ?? '',
                'places' => $s->nbr_places_disponibles,
            ];
        }

        $avisModels = $this->avisDAO->findByFilm($filmModel->id_film);
        $avis = $avisModels->map(function ($a): array {
            return [
                'initiales' => $a->compte ? $a->compte->initiales() : 'SP',
                'nom' => $a->compte ? $a->compte->nomCourt() : 'Spectateur',
                'dateAvi' => $a->date_avis ? $this->formatDateFr($a->date_avis) : '',
                'noteAvi' => (string) $a->note_spectateur,
                'avisAvi' => $a->avis_spectateur,
            ];
        })->all();

        $nbAvis = count($avis);
        $moyenne = $nbAvis > 0
            ? number_format((float) $avisModels->avg('note_spectateur'), 1, ',', ' ')
            : '–';

        return view('film', [
            'film' => $film,
            'jours' => $this->formatJours($dates),
            'selectedDate' => $selectedDate,
            'selectedCinema' => $selectedCinema,
            'cinemasDisponibles' => $cinemasDisponibles,
            'versions' => $versions,
            'avis' => $avis,
            'nbAvis' => $nbAvis,
            'moyenneNote' => $moyenne,
        ]);
    }

    public function ajouterAvis(Request $request, string $id): RedirectResponse
    {
        $film = $this->filmDAO->findById($id) ?? abort(404);

        $validated = $request->validate([
            'note_spectateur' => ['required', 'integer', 'min:1', 'max:5'],
            'avis_spectateur' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $compte = $this->getCurrentCompte();
        if (! $compte) {
            return redirect()->route('connexion')->with('erreur', 'Connecte-toi pour publier un avis.');
        }

        $this->avisDAO->create(
            $film->id_film,
            $compte->id_compte,
            (int) $validated['note_spectateur'],
            $validated['avis_spectateur']
        );

        return redirect()->route('film', $film->id_film)->with('succes', 'Ton avis a bien été enregistré !');
    }

    public function offres(): View
    {
        $offres = $this->offreDAO->findAll()->map(fn ($o): array => [
            'idOff' => $o->id_offre,
            'libelleOff' => $o->libelle_offre,
            'conditionOff' => $o->condition_offre ?: 'Valable dans tous nos cinémas',
            'prix' => (float) $o->tarif,
            'defaut' => 0,
        ])->all();

        return view('offres', ['offres' => $offres]);
    }

    public function reservation(string $id): View
    {
        $seanceModel = $this->seanceDAO->findByIdWithDetails($id) ?? abort(404);
        $filmModel = $seanceModel->film ?? abort(404);
        $cinemaModel = $seanceModel->salle?->cinema;
        [$c1, $c2] = $filmModel->couleursAffiche();

        $seance = [
            'idSea' => $seanceModel->id_seance,
            'idCin' => $cinemaModel?->id_cinema ?? 'cin-0001',
            'titreFil' => $filmModel->titre_film,
            'dureeFil' => $filmModel->dureeFormatee(),
            'c1' => $c1,
            'c2' => $c2,
            'afficheUrl' => $filmModel->afficheUrl(),
            'dateSea' => $seanceModel->date_seance ? $this->formatDateFr($seanceModel->date_seance) : '',
            'heureSea' => $seanceModel->heure_seance,
            'langue' => $seanceModel->version ?: 'VF',
            'nomCin' => $cinemaModel?->nom_cinema ?? 'CineForAll',
            'numeroSal' => $seanceModel->salle?->numero_salle ?? 'Salle 1',
            'placesDisponiblesSea' => $seanceModel->nbr_places_disponibles,
        ];

        $offres = $this->offreDAO->findAll()->map(fn ($o): array => [
            'idOff' => $o->id_offre,
            'libelleOff' => $o->libelle_offre,
            'conditionOff' => $o->condition_offre ?: 'Valable dans tous nos cinémas',
            'prix' => (float) $o->tarif,
            'defaut' => 0,
        ])->all();

        return view('reservation', ['seance' => $seance, 'offres' => $offres]);
    }

    public function commandeRecap(Request $request): View|RedirectResponse
    {
        if ($request->isMethod('post')) {
            $idSeance = (string) $request->input('id_seance', '');
            $places = (array) $request->input('places', []);
            $request->session()->put('commande_en_cours', [
                'id_seance' => $idSeance,
                'places' => $places,
            ]);
        }

        $commande = $this->buildCommandeFromSession($request);
        if (! $commande) {
            return redirect()->route('seances')->with('erreur', 'Sélectionne d’abord une séance et tes places.');
        }

        return view('commande', ['commande' => $commande]);
    }

    public function confirmation(Request $request): View|RedirectResponse
    {
        $commande = $this->buildCommandeFromSession($request);
        if (! $commande) {
            return redirect()->route('seances');
        }

        if ($request->isMethod('post')) {
            $compte = $this->getCurrentCompte() ?? $this->compteDAO->findDefaultCompte();
            $paiementMap = [
                'carte' => 'Carte bancaire',
                'paypal' => 'PayPal',
                'applepay' => 'Apple Pay',
            ];
            $moyenPaiement = $paiementMap[$request->input('paiement', 'carte')] ?? 'Carte bancaire';

            if ($compte) {
                try {
                    $reservation = $this->reservationDAO->createReservation(
                        $compte->id_compte,
                        $commande['idSea'],
                        $commande['primaryOffreId'],
                        $commande['totalPlaces'],
                        $moyenPaiement
                    );

                    $commande['idRes'] = $reservation->reference_reservation;
                    $request->session()->put('derniere_commande', $commande);
                    $request->session()->forget('commande_en_cours');
                } catch (RuntimeException $e) {
                    return redirect()->route('reservation', $commande['idSea'])
                        ->with('erreur', $e->getMessage());
                }
            }
        } elseif ($request->session()->has('derniere_commande')) {
            $commande = $request->session()->get('derniere_commande');
        }

        return view('confirmation', ['commande' => $commande]);
    }

    public function connexion(): View
    {
        return view('connexion');
    }

    public function traiterConnexion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mailCom' => ['required', 'email'],
            'mdpCom' => ['required', 'string'],
        ]);

        $compte = $this->compteDAO->authenticate($validated['mailCom'], $validated['mdpCom']);
        if (! $compte) {
            return back()->withInput()->withErrors([
                'mailCom' => 'Identifiants incorrects. (Comptes de test : lea.dupont@email.fr / password ou admin.maxime@cineforall.fr / admin123)',
            ]);
        }

        $request->session()->put('compte_id', $compte->id_compte);
        $request->session()->put('is_admin', $this->compteDAO->isAdmin($compte->id_compte));

        return redirect()->route('compte')->with('succes', 'Bienvenue '.$compte->pre_client.' !');
    }

    public function inscription(): View
    {
        return view('inscription');
    }

    public function traiterInscription(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomCli' => ['required', 'string', 'max:255'],
            'preCli' => ['required', 'string', 'max:255'],
            'mailCom' => ['required', 'email', 'max:255', 'unique:compte,mail_compte'],
            'mdpCom' => ['required', 'string', 'min:6', 'confirmed'],
            'dateNaissanceCli' => ['nullable', 'date'],
            'portableCli' => ['nullable', 'string', 'max:30'],
            'adresseCli' => ['nullable', 'string', 'max:255'],
            'cpCli' => ['nullable', 'string', 'max:10'],
            'villeCli' => ['nullable', 'string', 'max:255'],
        ]);

        $compte = $this->compteDAO->register([
            'nom_client' => $validated['nomCli'],
            'pre_client' => $validated['preCli'],
            'mail_compte' => $validated['mailCom'],
            'mdp_compte' => $validated['mdpCom'],
            'date_naissance_client' => $validated['dateNaissanceCli'] ?? null,
            'portable_client' => $validated['portableCli'] ?? null,
            'adresse_client' => $validated['adresseCli'] ?? null,
            'cp_client' => $validated['cpCli'] ?? null,
            'ville_client' => $validated['villeCli'] ?? null,
            'actualites' => $request->boolean('actualitesCom'),
        ]);

        $request->session()->put('compte_id', $compte->id_compte);
        $request->session()->put('is_admin', false);

        return redirect()->route('compte')->with('succes', 'Ton compte a bien été créé !');
    }

    public function deconnexion(Request $request): RedirectResponse
    {
        $request->session()->forget(['compte_id', 'is_admin', 'commande_en_cours']);

        return redirect()->route('accueil')->with('succes', 'Tu es bien déconnecté.');
    }

    public function compte(): View
    {
        $compteModel = $this->getCurrentCompte() ?? $this->compteDAO->findDefaultCompte() ?? abort(404);
        $reservationsModels = $this->reservationDAO->findByCompte($compteModel->id_compte);

        $adresseParts = array_filter([
            $compteModel->adresse_client,
            trim(($compteModel->cp_client ?? '').' '.($compteModel->ville_client ?? '')),
        ]);

        $compte = [
            'initiales' => $compteModel->initiales(),
            'prenom' => $compteModel->pre_client,
            'nom' => $compteModel->nom_client,
            'mail' => $compteModel->mail_compte,
            'portable' => $compteModel->portable_client ?: 'Non renseigné',
            'adresse' => $adresseParts !== [] ? implode(', ', $adresseParts) : 'Non renseignée',
            'isAdmin' => $compteModel->admin !== null,
        ];

        $reservations = $reservationsModels->map(function ($r): array {
            $seance = $r->seance;
            $dateSeance = $seance?->date_seance;

            return [
                'idRes' => $r->reference_reservation,
                'titreFil' => $seance?->film?->titre_film ?? 'Film',
                'nomCin' => $seance?->salle?->cinema?->nom_cinema ?? 'Cinéma',
                'dateSea' => $dateSeance ? $dateSeance->format('d/m/Y') : '',
                'heureSea' => $seance?->heure_seance ?? '',
                'places' => $r->nbr_places_reservation,
                'statut' => $r->statut,
                'avenir' => $dateSeance ? $dateSeance->isFuture() || $dateSeance->isToday() : false,
            ];
        })->all();

        return view('compte', [
            'compte' => $compte,
            'reservations' => $reservations,
            'connecte' => true,
        ]);
    }

    // ==================== ADMINISTRATION ====================

    public function adminFilms(Request $request): View
    {
        $filters = [
            'q' => $request->query('q'),
            'genre' => $request->query('genre'),
            'statut' => $request->query('statut'),
        ];

        $films = $this->filmDAO->findAllForAdmin($filters)->map(fn (Film $f): array => [
            'idFil' => $f->id_film,
            'titreFil' => $f->titre_film,
            'genreFil' => $f->genre ?: '–',
            'dureeFil' => $f->dureeFormatee(),
            'dateSortieFil' => $f->date_sortie ? $f->date_sortie->format('d/m/Y') : '–',
            'publie' => $f->publie,
        ])->all();

        return view('admin.films', [
            'films' => $films,
            'genres' => $this->filmDAO->getFilterOptions()['genres'],
            'filters' => $filters,
            'admin' => true,
        ]);
    }

    public function adminFilmForm(?string $id = null): View
    {
        $f = [];
        if ($id !== null) {
            $filmModel = $this->filmDAO->findByIdWithDetails($id) ?? abort(404);
            $real = $filmModel->realisateurs->first();
            $f = [
                'idFil' => $filmModel->id_film,
                'titreFil' => $filmModel->titre_film,
                'afficheUrl' => $filmModel->afficheUrl(),
                'dateSortieIso' => $filmModel->date_sortie ? $filmModel->date_sortie->format('Y-m-d') : '',
                'dureeFil' => $filmModel->dureeFormatee(),
                'genreFil' => $filmModel->genre,
                'nationaliteFil' => $filmModel->nationalite,
                'restrictionFil' => $filmModel->restriction,
                'langueFil' => $filmModel->langue_film,
                'realisateur' => $real ? $real->nomComplet() : '',
                'acteurs' => $filmModel->acteurs->map(fn ($a): string => $a->nomComplet())->all(),
                'synopsisFil' => $filmModel->synopsis,
                'publie' => $filmModel->publie,
            ];
        }

        return view('admin.film-form', [
            'f' => $f,
            'modifier' => $id !== null,
            'admin' => true,
        ]);
    }

    public function adminFilmStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'titreFil' => ['required', 'string', 'max:255'],
            'dateSortieFil' => ['nullable', 'date'],
            'dureeFil' => ['required', 'string', 'max:20'],
            'genreFil' => ['nullable', 'string', 'max:255'],
            'nationaliteFil' => ['nullable', 'string', 'max:255'],
            'restrictionFil' => ['nullable', 'string', 'max:100'],
            'langueFil' => ['nullable', 'string', 'max:100'],
            'realisateur' => ['nullable', 'string', 'max:255'],
            'acteurs' => ['nullable', 'string', 'max:500'],
            'synopsisFil' => ['nullable', 'string'],
            'afficheFil' => ['nullable', 'image', 'max:2048'],
        ]);

        $afficheFilename = null;
        if ($request->hasFile('afficheFil')) {
            $file = $request->file('afficheFil');
            $afficheFilename = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName());
            $file->move(public_path('IMG'.DIRECTORY_SEPARATOR.'affiche film'), $afficheFilename);
        }

        $this->filmDAO->create([
            'titre_film' => $validated['titreFil'],
            'affiche_film' => $afficheFilename,
            'date_sortie' => $validated['dateSortieFil'] ?? null,
            'duree' => $this->parseDurationInput($validated['dureeFil']),
            'genre' => $validated['genreFil'] ?? null,
            'nationalite' => $validated['nationaliteFil'] ?? null,
            'restriction' => $validated['restrictionFil'] ?? 'Tous publics',
            'langue_film' => $validated['langueFil'] ?? 'VF / VOSTFR',
            'realisateur_nom' => $validated['realisateur'] ?? null,
            'acteurs_noms' => $validated['acteurs'] ?? null,
            'synopsis' => $validated['synopsisFil'] ?? null,
            'publie' => true,
        ]);

        return redirect()->route('admin.films')->with('succes', 'Le film a bien été ajouté.');
    }

    public function adminFilmUpdate(Request $request, string $id): RedirectResponse
    {
        $film = $this->filmDAO->findById($id) ?? abort(404);

        $validated = $request->validate([
            'titreFil' => ['required', 'string', 'max:255'],
            'dateSortieFil' => ['nullable', 'date'],
            'dureeFil' => ['required', 'string', 'max:20'],
            'genreFil' => ['nullable', 'string', 'max:255'],
            'nationaliteFil' => ['nullable', 'string', 'max:255'],
            'restrictionFil' => ['nullable', 'string', 'max:100'],
            'langueFil' => ['nullable', 'string', 'max:100'],
            'realisateur' => ['nullable', 'string', 'max:255'],
            'acteurs' => ['nullable', 'string', 'max:500'],
            'synopsisFil' => ['nullable', 'string'],
            'afficheFil' => ['nullable', 'image', 'max:2048'],
        ]);

        $afficheFilename = $film->affiche_film;
        if ($request->hasFile('afficheFil')) {
            $file = $request->file('afficheFil');
            $afficheFilename = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName());
            $file->move(public_path('IMG'.DIRECTORY_SEPARATOR.'affiche film'), $afficheFilename);
        }

        $this->filmDAO->update($film, [
            'titre_film' => $validated['titreFil'],
            'affiche_film' => $afficheFilename,
            'date_sortie' => $validated['dateSortieFil'] ?? null,
            'duree' => $this->parseDurationInput($validated['dureeFil']),
            'genre' => $validated['genreFil'] ?? null,
            'nationalite' => $validated['nationaliteFil'] ?? null,
            'restriction' => $validated['restrictionFil'] ?? 'Tous publics',
            'langue_film' => $validated['langueFil'] ?? 'VF / VOSTFR',
            'realisateur_nom' => $validated['realisateur'] ?? null,
            'acteurs_noms' => $validated['acteurs'] ?? null,
            'synopsis' => $validated['synopsisFil'] ?? null,
        ]);

        return redirect()->route('admin.films')->with('succes', 'Le film a bien été mis à jour.');
    }

    public function adminFilmDelete(string $id): RedirectResponse
    {
        $this->filmDAO->delete($id);

        return redirect()->route('admin.films')->with('succes', 'Le film a bien été supprimé.');
    }

    public function adminCinemas(Request $request): View
    {
        $filters = [
            'q' => $request->query('q'),
            'departement' => $request->query('departement'),
            'statut' => $request->query('statut'),
            'tri' => 'reseau',
        ];

        $paginator = $this->cinemaDAO->searchAndPaginate($filters, 20);
        $cinemas = collect($paginator->items())
            ->map(fn (Cinema $c): array => $this->formatCinemaCard($c))
            ->all();

        return view('admin.cinemas', [
            'cinemas' => $cinemas,
            'paginator' => $paginator,
            'departements' => $this->cinemaDAO->getTopDepartements(20),
            'filters' => $filters,
            'admin' => true,
        ]);
    }

    public function adminCinemaForm(?string $id = null): View
    {
        $c = [
            'idCin' => '',
            'nomCin' => '',
            'rueCin' => '',
            'codePostalCin' => '',
            'villeCin' => '',
            'telCin' => '',
            'accessibiliteCin' => 'Accessible PMR',
            'ouvertureCin' => '10:00',
            'fermetureCin' => '23:00',
            'ouvertCin' => true,
            'presentationCin' => '',
        ];
        $salles = [['idSal' => '1', 'numeroSal' => 'Salle 1', 'capaciteSal' => 150]];

        if ($id !== null) {
            $cinemaModel = $this->cinemaDAO->findById($id) ?? abort(404);
            $c = $this->formatCinemaCard($cinemaModel);
            $salles = $cinemaModel->salles->map(fn ($s): array => [
                'idSal' => $s->id_salle,
                'numeroSal' => $s->numero_salle,
                'capaciteSal' => $s->nbr_places,
            ])->all();

            if ($salles === []) {
                $salles = [['idSal' => '1', 'numeroSal' => 'Salle 1', 'capaciteSal' => 150]];
            }
        }

        return view('admin.cinema-form', [
            'c' => $c,
            'salles' => $salles,
            'modifier' => $id !== null,
            'admin' => true,
        ]);
    }

    public function adminCinemaStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomCin' => ['required', 'string', 'max:255'],
            'villeCin' => ['required', 'string', 'max:255'],
            'rueCin' => ['nullable', 'string', 'max:255'],
            'codePostalCin' => ['nullable', 'string', 'max:10'],
            'telCin' => ['nullable', 'string', 'max:30'],
            'accessibiliteCin' => ['nullable', 'string', 'max:255'],
            'heureOuvertureCin' => ['nullable', 'string', 'max:10'],
            'heureFermetureCin' => ['nullable', 'string', 'max:10'],
            'presentationCin' => ['nullable', 'string'],
        ]);

        $this->cinemaDAO->create([
            'nom_cinema' => $validated['nomCin'],
            'ville_cinema' => $validated['villeCin'],
            'rue_cinema' => $validated['rueCin'] ?? null,
            'code_postal' => $validated['codePostalCin'] ?? '',
            'tel_cinema' => $validated['telCin'] ?? null,
            'accessibilite' => $validated['accessibiliteCin'] ?? 'Accessible PMR',
            'heure_ouverture' => $validated['heureOuvertureCin'] ?? '10:00',
            'heure_fermeture' => $validated['heureFermetureCin'] ?? '23:00',
            'ouvert_ferme' => $request->boolean('ouvertFermeCin'),
            'presentation_cinema' => $validated['presentationCin'] ?? null,
        ], (array) $request->input('capaciteSal', [150]));

        return redirect()->route('admin.cinemas')->with('succes', 'Le cinéma a bien été créé.');
    }

    public function adminCinemaUpdate(Request $request, string $id): RedirectResponse
    {
        $cinema = $this->cinemaDAO->findById($id) ?? abort(404);

        $validated = $request->validate([
            'nomCin' => ['required', 'string', 'max:255'],
            'villeCin' => ['required', 'string', 'max:255'],
            'rueCin' => ['nullable', 'string', 'max:255'],
            'codePostalCin' => ['nullable', 'string', 'max:10'],
            'telCin' => ['nullable', 'string', 'max:30'],
            'accessibiliteCin' => ['nullable', 'string', 'max:255'],
            'heureOuvertureCin' => ['nullable', 'string', 'max:10'],
            'heureFermetureCin' => ['nullable', 'string', 'max:10'],
            'presentationCin' => ['nullable', 'string'],
        ]);

        $this->cinemaDAO->update($cinema, [
            'nom_cinema' => $validated['nomCin'],
            'ville_cinema' => $validated['villeCin'],
            'rue_cinema' => $validated['rueCin'] ?? null,
            'code_postal' => $validated['codePostalCin'] ?? '',
            'tel_cinema' => $validated['telCin'] ?? null,
            'accessibilite' => $validated['accessibiliteCin'] ?? 'Accessible PMR',
            'heure_ouverture' => $validated['heureOuvertureCin'] ?? '10:00',
            'heure_fermeture' => $validated['heureFermetureCin'] ?? '23:00',
            'ouvert_ferme' => $request->boolean('ouvertFermeCin'),
            'presentation_cinema' => $validated['presentationCin'] ?? null,
        ], (array) $request->input('capaciteSal', []));

        return redirect()->route('admin.cinemas')->with('succes', 'Le cinéma a bien été mis à jour.');
    }

    public function adminCinemaDelete(string $id): RedirectResponse
    {
        $this->cinemaDAO->delete($id);

        return redirect()->route('admin.cinemas')->with('succes', 'Le cinéma a bien été supprimé.');
    }

    // ==================== HELPERS DE FORMATAGE ====================

    private function getCurrentCompte(): ?Compte
    {
        $compteId = session('compte_id');
        if (is_string($compteId) && $compteId !== '') {
            return $this->compteDAO->findById($compteId);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFilmCard(Film $film): array
    {
        [$c1, $c2] = $film->couleursAffiche();

        return [
            'idFil' => $film->id_film,
            'titreFil' => $film->titre_film,
            'afficheFil' => $film->affiche_film,
            'afficheUrl' => $film->afficheUrl(),
            'genreFil' => $film->genre ?: 'Film',
            'dureeFil' => $film->dureeFormatee(),
            'restrictionFil' => $film->restriction ?: 'Tous publics',
            'c1' => $c1,
            'c2' => $c2,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCinemaCard(Cinema $cinema): array
    {
        return [
            'idCin' => $cinema->id_cinema,
            'nomCin' => $cinema->nom_cinema,
            'villeCin' => $cinema->ville_cinema,
            'depCin' => $cinema->departementLabel(),
            'rueCin' => $cinema->rue_cinema ?: 'Adresse non précisée',
            'codePostalCin' => $cinema->code_postal,
            'nbSallesCin' => $cinema->nombre_salles,
            'accessibiliteCin' => $cinema->accessibilite ?: 'Accessible PMR',
            'horairesCin' => $cinema->horairesFormates(),
            'ouvertureCin' => $cinema->heure_ouverture ?: '10:00',
            'fermetureCin' => $cinema->heure_fermeture ?: '23:00',
            'ouvertCin' => (bool) $cinema->ouvert_ferme,
            'telCin' => $cinema->tel_cinema ?: '',
            'presentationCin' => $cinema->presentation_cinema ?: '',
            'c1' => '#6a6a77',
            'c2' => '#2c2c34',
        ];
    }

    /**
     * @param  list<string>  $dates
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function formatJours(array $dates): array
    {
        $joursNoms = ['DIM', 'LUN', 'MAR', 'MER', 'JEU', 'VEN', 'SAM'];
        $result = [];

        foreach ($dates as $iso) {
            $carbon = Carbon::parse($iso);
            $result[] = [$joursNoms[$carbon->dayOfWeek], $carbon->format('d'), $iso];
        }

        return $result;
    }

    private function formatDateFr(Carbon $date): string
    {
        $mois = [
            1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
            5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
            9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
        ];

        return $date->day.' '.($mois[$date->month] ?? '').' '.$date->year;
    }

    /**
     * @return ?array<string, mixed>
     */
    private function buildCommandeFromSession(Request $request): ?array
    {
        $sessionData = $request->session()->get('commande_en_cours');
        $idSeance = $sessionData['id_seance'] ?? null;

        $seanceModel = is_string($idSeance) && $idSeance !== ''
            ? $this->seanceDAO->findByIdWithDetails($idSeance)
            : Seance::query()->with(['film', 'salle.cinema'])->first();

        if (! $seanceModel || ! $seanceModel->film) {
            return null;
        }

        $places = (array) ($sessionData['places'] ?? []);
        $offres = $this->offreDAO->findAll();

        $lignes = [];
        $total = 0.0;
        $totalPlaces = 0;
        $primaryOffreId = $offres->first()?->id_offre ?? 'off-0001';

        foreach ($offres as $offre) {
            $q = (int) ($places[$offre->id_offre] ?? 0);
            if ($q > 0) {
                if ($totalPlaces === 0) {
                    $primaryOffreId = $offre->id_offre;
                }
                $sousTotal = $q * (float) $offre->tarif;
                $lignes[] = [
                    'quantite' => $q,
                    'libelleOff' => $offre->libelle_offre,
                    'montant' => number_format($sousTotal, 2, ',', ' '),
                ];
                $total += $sousTotal;
                $totalPlaces += $q;
            }
        }

        if ($totalPlaces === 0 && $offres->isNotEmpty()) {
            $first = $offres->first();
            $primaryOffreId = $first->id_offre;
            $total = (float) $first->tarif;
            $totalPlaces = 1;
            $lignes[] = [
                'quantite' => 1,
                'libelleOff' => $first->libelle_offre,
                'montant' => number_format($total, 2, ',', ' '),
            ];
        }

        [$c1, $c2] = $seanceModel->film->couleursAffiche();

        return [
            'idRes' => 'EN-ATTENTE',
            'idSea' => $seanceModel->id_seance,
            'primaryOffreId' => $primaryOffreId,
            'totalPlaces' => $totalPlaces,
            'titreFil' => $seanceModel->film->titre_film,
            'c1' => $c1,
            'c2' => $c2,
            'afficheUrl' => $seanceModel->film->afficheUrl(),
            'nomCin' => $seanceModel->salle?->cinema?->nom_cinema ?? 'CineForAll',
            'numeroSal' => $seanceModel->salle?->numero_salle ?? 'Salle 1',
            'dateSea' => $seanceModel->date_seance ? $this->formatDateFr($seanceModel->date_seance) : '',
            'heureSea' => $seanceModel->heure_seance,
            'langue' => $seanceModel->version ?: 'VF',
            'lignes' => $lignes,
            'total' => number_format($total, 2, ',', ' '),
        ];
    }

    private function parseDurationInput(string $raw): int
    {
        $raw = trim($raw);
        if (preg_match('/^(\d+)\s*h\s*(\d{0,2})$/i', $raw, $m)) {
            return ((int) $m[1] * 60) + (int) ($m[2] ?: 0);
        }

        $minutes = (int) preg_replace('/\D+/', '', $raw);

        return $minutes > 0 ? $minutes : 120;
    }
}
