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

    /**
     * Affiche la page d'accueil avec les films à l'affiche et 3 cinémas mis en avant.
     */
    public function accueil(): View
    {
        $filmsModeles = $this->filmDAO->findAllPublished();
        $films = [];
        foreach ($filmsModeles as $film) {
            $films[] = $this->formatFilmCard($film);
        }

        $cinemasModeles = $this->cinemaDAO->findFeatured(3);
        $cinemas = [];
        foreach ($cinemasModeles as $cinema) {
            $cinemas[] = $this->formatCinemaCard($cinema);
        }

        $villes = $this->cinemaDAO->getVillesPrincipales(25);
        $totalCinemas = $this->cinemaDAO->countAll();

        return view('accueil', [
            'films' => $films,
            'nombreFilms' => count($films),
            'cinemas' => $cinemas,
            'villes' => $villes,
            'totalCinemas' => $totalCinemas,
        ]);
    }

    /**
     * Affiche le catalogue des films avec recherche, filtres et pagination.
     */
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

        $films = [];
        foreach ($paginator->items() as $film) {
            $films[] = $this->formatFilmCard($film);
        }

        return view('catalogue', [
            'films' => $films,
            'paginator' => $paginator,
            'totalFilms' => $this->filmDAO->countPublished(),
            'options' => $this->filmDAO->getFilterOptions(),
            'filters' => $filters,
        ]);
    }

    /**
     * Affiche l'annuaire des cinémas avec recherche, filtre par région/PMR et pagination.
     */
    public function cinemas(Request $request): View
    {
        $recherche = $request->query('q');
        if (empty($recherche)) {
            $recherche = $request->query('ville');
        }

        $filters = [
            'q' => $recherche,
            'region' => $request->query('region'),
            'pmr' => $request->query('pmr'),
            'tri' => $request->query('tri'),
        ];

        $paginator = $this->cinemaDAO->searchAndPaginate($filters, 24);

        $cinemas = [];
        foreach ($paginator->items() as $cinema) {
            $cinemas[] = $this->formatCinemaCard($cinema);
        }

        return view('cinemas', [
            'cinemas' => $cinemas,
            'paginator' => $paginator,
            'totalCinemas' => $this->cinemaDAO->countAll(),
            'regions' => $this->cinemaDAO->getRegionsAvecCompteur(),
            'filters' => $filters,
        ]);
    }

    /**
     * Affiche la programmation (les séances) d'un cinéma choisi.
     */
    public function seances(Request $request, ?string $id = null): View
    {
        if (! empty($id)) {
            $cinemaId = $id;
        } elseif (! empty($request->query('cinema'))) {
            $cinemaId = (string) $request->query('cinema');
        } else {
            $cinemaId = 'cin-0001';
        }

        $cinemaModel = $this->cinemaDAO->findById($cinemaId);
        if ($cinemaModel === null) {
            $cinemaModel = $this->cinemaDAO->findNetworkCinemas(1)->first();
        }
        if ($cinemaModel === null) {
            abort(404);
        }

        $cinemasList = $this->cinemaDAO->findNetworkCinemas(40);
        if (! $cinemasList->contains('id_cinema', $cinemaModel->id_cinema)) {
            $cinemasList->prepend($cinemaModel);
        }

        $cinemasFormates = [];
        foreach ($cinemasList as $c) {
            $cinemasFormates[] = $this->formatCinemaCard($c);
        }

        $dates = $this->seanceDAO->getDatesDisponibles($cinemaModel->id_cinema);
        $selectedDate = $request->query('date');
        $selectedVersion = $request->query('version');

        $seancesModels = $this->seanceDAO->findByCinema($cinemaModel->id_cinema, $selectedDate, $selectedVersion);

        $programmeParFilm = [];
        foreach ($seancesModels as $seance) {
            if ($seance->film === null) {
                continue;
            }

            $filmId = $seance->film->id_film;
            if (! isset($programmeParFilm[$filmId])) {
                $programmeParFilm[$filmId] = [
                    'film' => $this->formatFilmCard($seance->film),
                    'versions' => [],
                ];
            }

            if (! empty($seance->version)) {
                $version = $seance->version;
            } else {
                $version = 'VF';
            }

            $dateTexte = '';
            if ($seance->date_seance !== null) {
                $dateTexte = $seance->date_seance->format('d/m/Y');
            }

            $nomSalle = 'Salle 1';
            if ($seance->salle !== null) {
                $nomSalle = $seance->salle->numero_salle;
            }

            $programmeParFilm[$filmId]['versions'][$version][] = [
                'idSea' => $seance->id_seance,
                'heureSea' => $seance->heure_seance,
                'dateSea' => $dateTexte,
                'salle' => $nomSalle,
                'places' => $seance->nbr_places_disponibles,
            ];
        }

        return view('seances', [
            'cinema' => $this->formatCinemaCard($cinemaModel),
            'cinemas' => $cinemasFormates,
            'jours' => $this->formatJours($dates),
            'selectedDate' => $selectedDate,
            'selectedVersion' => $selectedVersion,
            'programme' => array_values($programmeParFilm),
        ]);
    }

    /**
     * Affiche la fiche complète d'un film (infos, séances, réalisateur, acteurs et avis).
     */
    public function film(Request $request, string $id): View
    {
        $filmModel = $this->filmDAO->findByIdWithDetails($id);
        if ($filmModel === null) {
            abort(404);
        }

        $base = $this->formatFilmCard($filmModel);

        // Préparation du réalisateur
        $realisateur = $filmModel->realisateurs->first();
        $bioMorceaux = [];
        if ($realisateur !== null) {
            if ($realisateur->date_naissance_real !== null) {
                $bioMorceaux[] = 'Né en '.$realisateur->date_naissance_real->format('Y');
            }
            if (! empty($realisateur->presentation_real)) {
                $bioMorceaux[] = $realisateur->presentation_real;
            }
            if (! empty($realisateur->prochaine_sortie_real)) {
                $bioMorceaux[] = 'Prochaine sortie : '.$realisateur->prochaine_sortie_real;
            }
        }

        if ($realisateur !== null) {
            $realInitiales = $realisateur->initiales();
            $realNom = $realisateur->nomComplet();
        } else {
            $realInitiales = 'NR';
            $realNom = 'Réalisateur non renseigné';
        }

        if (count($bioMorceaux) > 0) {
            $realBio = implode(' · ', $bioMorceaux);
        } else {
            $realBio = 'Information non renseignée.';
        }

        // Préparation des acteurs
        $couleursActeurs = [
            ['#7a3a8a', '#e8a84a'],
            ['#3a5a3a', '#e8a84a'],
            ['#8a3a1a', '#d8a84a'],
            ['#2a6a4a', '#c85a2a'],
        ];

        $acteurs = [];
        $indexActeur = 0;
        foreach ($filmModel->acteurs as $acteur) {
            $couleur = $couleursActeurs[$indexActeur % count($couleursActeurs)];

            if (! empty($acteur->pays_acteur)) {
                $roleTexte = $acteur->pays_acteur;
            } else {
                $roleTexte = 'Distribution';
            }

            $acteurs[] = [
                'initiales' => $acteur->initiales(),
                'nom' => $acteur->nomComplet(),
                'role' => $roleTexte,
                'c1' => $couleur[0],
                'c2' => $couleur[1],
            ];
            $indexActeur++;
        }

        // Préparation des infos générales du film
        if ($filmModel->date_sortie !== null) {
            $dateSortieTexte = $this->formatDateFr($filmModel->date_sortie);
        } else {
            $dateSortieTexte = 'À venir';
        }

        $nationaliteTexte = ! empty($filmModel->nationalite) ? $filmModel->nationalite : 'Non précisée';
        $langueTexte = ! empty($filmModel->langue_film) ? $filmModel->langue_film : 'VF / VOSTFR';
        $synopsisTexte = ! empty($filmModel->synopsis) ? $filmModel->synopsis : 'Aucun synopsis renseigné pour ce film.';

        $film = array_merge($base, [
            'dateSortieFil' => $dateSortieTexte,
            'nationaliteFil' => $nationaliteTexte,
            'langueFil' => $langueTexte,
            'synopsisFil' => $synopsisTexte,
            'realisateur' => [
                'initiales' => $realInitiales,
                'nom' => $realNom,
                'bio' => $realBio,
            ],
            'acteurs' => $acteurs,
        ]);

        // Séances du film
        $selectedCinema = $request->query('cinema');
        $selectedDate = $request->query('date');
        $seances = $this->seanceDAO->findByFilm($filmModel->id_film, $selectedCinema, $selectedDate);
        $dates = $this->seanceDAO->getDatesDisponibles($selectedCinema, $filmModel->id_film);

        $cinemasDisponibles = [];
        foreach ($filmModel->seances as $s) {
            if ($s->salle !== null && $s->salle->cinema !== null) {
                $cin = $s->salle->cinema;
                $cinemasDisponibles[$cin->id_cinema] = $cin->nom_cinema;
            }
        }

        $versions = [];
        foreach ($seances as $s) {
            if (! empty($s->version)) {
                $version = $s->version;
            } else {
                $version = 'VF';
            }

            $nomSalle = 'Salle 1';
            $nomCinema = '';
            if ($s->salle !== null) {
                $nomSalle = $s->salle->numero_salle;
                if ($s->salle->cinema !== null) {
                    $nomCinema = $s->salle->cinema->nom_cinema;
                }
            }

            $versions[$version][] = [
                'idSea' => $s->id_seance,
                'heureSea' => $s->heure_seance,
                'salle' => $nomSalle,
                'cinema' => $nomCinema,
                'places' => $s->nbr_places_disponibles,
            ];
        }

        // Avis spectateurs
        $avisModels = $this->avisDAO->findByFilm($filmModel->id_film);
        $avis = [];
        foreach ($avisModels as $unAvis) {
            if ($unAvis->compte !== null) {
                $initialesAvis = $unAvis->compte->initiales();
                $nomAvis = $unAvis->compte->nomCourt();
            } else {
                $initialesAvis = 'SP';
                $nomAvis = 'Spectateur';
            }

            $dateAvisTexte = '';
            if ($unAvis->date_avis !== null) {
                $dateAvisTexte = $this->formatDateFr($unAvis->date_avis);
            }

            $avis[] = [
                'initiales' => $initialesAvis,
                'nom' => $nomAvis,
                'dateAvi' => $dateAvisTexte,
                'noteAvi' => (string) $unAvis->note_spectateur,
                'avisAvi' => $unAvis->avis_spectateur,
            ];
        }

        $nbAvis = count($avis);
        if ($nbAvis > 0) {
            $moyenneBrute = (float) $avisModels->avg('note_spectateur');
            $moyenne = number_format($moyenneBrute, 1, ',', ' ');
        } else {
            $moyenne = '–';
        }

        $compteConnecte = $this->getCurrentCompte();
        $aDejaNote = false;
        if ($compteConnecte !== null) {
            $aDejaNote = $this->avisDAO->clientADejaNote($filmModel->id_film, $compteConnecte->id_compte);
        }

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
            'aDejaNote' => $aDejaNote,
        ]);
    }

    /**
     */
    public function ajouterAvis(Request $request, string $id): RedirectResponse
    {
        $film = $this->filmDAO->findById($id);
        if ($film === null) {
            abort(404);
        }

        $compte = $this->getCurrentCompte();
        if ($compte === null) {
            return redirect()->route('connexion')->with('erreur', 'Connecte-toi pour publier un avis.');
        }

        // 1 seul avis autorisé par client et par film
        if ($this->avisDAO->clientADejaNote($film->id_film, $compte->id_compte)) {
            return redirect()->route('film', $film->id_film)
                ->with('erreur', 'Tu as déjà publié un avis sur ce film (un seul avis autorisé par film).');
        }

        $validated = $request->validate([
            'note_spectateur' => ['required', 'integer', 'min:1', 'max:5'],
            'avis_spectateur' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->avisDAO->create(
            $film->id_film,
            $compte->id_compte,
            (int) $validated['note_spectateur'],
            $validated['avis_spectateur']
        );

        return redirect()->route('film', $film->id_film)->with('succes', 'Ton avis a bien été enregistré !');
    }

    /**
     * Affiche la page des offres et tarifs.
     */
    public function offres(): View
    {
        $offresModeles = $this->offreDAO->findAll();
        $offres = [];

        foreach ($offresModeles as $offre) {
            if (! empty($offre->condition_offre)) {
                $condition = $offre->condition_offre;
            } else {
                $condition = 'Valable dans tous nos cinémas';
            }

            $offres[] = [
                'idOff' => $offre->id_offre,
                'libelleOff' => $offre->libelle_offre,
                'conditionOff' => $condition,
                'prix' => (float) $offre->tarif,
                'defaut' => 0,
            ];
        }

        return view('offres', ['offres' => $offres]);
    }

    /**
     * Affiche la page de choix des places et tarifs pour une séance .
     */
    public function reservation(Request $request, string $id): View|RedirectResponse
    {
        $seanceModel = $this->seanceDAO->findByIdWithDetails($id);
        if ($seanceModel === null || $seanceModel->film === null) {
            abort(404);
        }

        // un visiteur non connecté est redirigé vers /connexion avec mémorisation de la séance
        $compteConnecte = $this->getCurrentCompte();
        if ($compteConnecte === null) {
            $request->session()->put('reservation_seance_id', $seanceModel->id_seance);

            return redirect()->route('connexion')
                ->with('erreur', 'Connecte-toi ou crée un compte pour réserver cette séance.');
        }

        $filmModel = $seanceModel->film;
        $couleurs = $filmModel->couleursAffiche();

        $idCinema = 'cin-0001';
        $nomCinema = 'CineForAll';
        $numeroSalle = 'Salle 1';

        if ($seanceModel->salle !== null) {
            $numeroSalle = $seanceModel->salle->numero_salle;
            if ($seanceModel->salle->cinema !== null) {
                $idCinema = $seanceModel->salle->cinema->id_cinema;
                $nomCinema = $seanceModel->salle->cinema->nom_cinema;
            }
        }

        $dateSeanceTexte = '';
        if ($seanceModel->date_seance !== null) {
            $dateSeanceTexte = $this->formatDateFr($seanceModel->date_seance);
        }

        $langue = 'VF';
        if (! empty($seanceModel->version)) {
            $langue = $seanceModel->version;
        }

        $seance = [
            'idSea' => $seanceModel->id_seance,
            'idCin' => $idCinema,
            'titreFil' => $filmModel->titre_film,
            'dureeFil' => $filmModel->dureeFormatee(),
            'c1' => $couleurs[0],
            'c2' => $couleurs[1],
            'afficheUrl' => $filmModel->afficheUrl(),
            'dateSea' => $dateSeanceTexte,
            'heureSea' => $seanceModel->heure_seance,
            'langue' => $langue,
            'nomCin' => $nomCinema,
            'numeroSal' => $numeroSalle,
            'placesDisponiblesSea' => $seanceModel->nbr_places_disponibles,
        ];

        $offresModeles = $this->offreDAO->findAll();
        $offres = [];
        foreach ($offresModeles as $offre) {
            if (! empty($offre->condition_offre)) {
                $condition = $offre->condition_offre;
            } else {
                $condition = 'Valable dans tous nos cinémas';
            }

            $offres[] = [
                'idOff' => $offre->id_offre,
                'libelleOff' => $offre->libelle_offre,
                'conditionOff' => $condition,
                'prix' => (float) $offre->tarif,
                'defaut' => 0,
            ];
        }

        return view('reservation', ['seance' => $seance, 'offres' => $offres]);
    }

    /**
     * Affiche le récapitulatif de commande et le choix du moyen de paiement.
     */
    public function commandeRecap(Request $request): View|RedirectResponse
    {
        if ($this->getCurrentCompte() === null) {
            $idSeanceDemandee = (string) $request->input('id_seance', '');
            if ($idSeanceDemandee !== '') {
                $request->session()->put('reservation_seance_id', $idSeanceDemandee);
            }

            return redirect()->route('connexion')
                ->with('erreur', 'Connecte-toi pour poursuivre ta réservation.');
        }

        if ($request->isMethod('post')) {
            $idSeance = (string) $request->input('id_seance', '');
            $places = (array) $request->input('places', []);

            $request->session()->put('commande_en_cours', [
                'id_seance' => $idSeance,
                'places' => $places,
            ]);
        }

        $commande = $this->buildCommandeFromSession($request);
        if ($commande === null) {
            return redirect()->route('seances')->with('erreur', 'Sélectionne d’abord une séance et tes places.');
        }

        return view('commande', ['commande' => $commande]);
    }

    /**
     * Valide la commande, enregistre la réservation en base et décrémente les places.
     */
    public function confirmation(Request $request): View|RedirectResponse
    {
        if ($this->getCurrentCompte() === null) {
            return redirect()->route('connexion')
                ->with('erreur', 'Connecte-toi pour finaliser ta réservation.');
        }

        $commande = $this->buildCommandeFromSession($request);
        if ($commande === null) {
            return redirect()->route('seances');
        }

        if ($request->isMethod('post')) {
            $compte = $this->getCurrentCompte();
            if ($compte === null) {
                $compte = $this->compteDAO->findDefaultCompte();
            }

            $codePaiement = (string) $request->input('paiement', 'carte');
            if ($codePaiement === 'paypal') {
                $moyenPaiement = 'PayPal';
            } elseif ($codePaiement === 'applepay') {
                $moyenPaiement = 'Apple Pay';
            } else {
                $moyenPaiement = 'Carte bancaire';
            }

            if ($compte !== null) {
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

    /**
     * Affiche le formulaire de connexion.
     */
    public function connexion(): View
    {
        return view('connexion');
    }

    /**
     * Vérifie les identifiants et connecte l'utilisateur en session.
     */
    public function traiterConnexion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mailCom' => ['required', 'email'],
            'mdpCom' => ['required', 'string'],
        ]);

        $compte = $this->compteDAO->authenticate($validated['mailCom'], $validated['mdpCom']);
        if ($compte === null) {
            return back()->withInput()->withErrors([
                'mailCom' => 'Identifiants incorrects. (Comptes de test : lea.dupont@email.fr / password ou admin.maxime@cineforall.fr / admin123)',
            ]);
        }

        $estAdmin = $this->compteDAO->isAdmin($compte->id_compte);
        $request->session()->put('compte_id', $compte->id_compte);
        $request->session()->put('is_admin', $estAdmin);

        // Si le visiteur venait d'un horaire de séance, on le ramène directement au tunnel
        $seanceEnAttente = $request->session()->pull('reservation_seance_id');
        if (! empty($seanceEnAttente)) {
            return redirect()->route('reservation', $seanceEnAttente)
                ->with('succes', 'Bienvenue '.$compte->pre_client.' ! Tu peux poursuivre ta réservation.');
        }

        return redirect()->route('compte')->with('succes', 'Bienvenue '.$compte->pre_client.' !');
    }

    /**
     * Affiche le formulaire d'inscription.
     */
    public function inscription(): View
    {
        return view('inscription');
    }

    /**
     * Valide le formulaire et crée un nouveau compte client.
     */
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

        // Si le visiteur venait d'un horaire de séance, on le ramène directement au tunnel
        $seanceEnAttente = $request->session()->pull('reservation_seance_id');
        if (! empty($seanceEnAttente)) {
            return redirect()->route('reservation', $seanceEnAttente)
                ->with('succes', 'Ton compte a bien été créé ! Tu peux poursuivre ta réservation.');
        }

        return redirect()->route('compte')->with('succes', 'Ton compte a bien été créé !');
    }

    /**
     * Déconnecte l'utilisateur en vidant ses informations de session.
     */
    public function deconnexion(Request $request): RedirectResponse
    {
        $request->session()->forget(['compte_id', 'is_admin', 'commande_en_cours']);

        return redirect()->route('accueil')->with('succes', 'Tu es bien déconnecté.');
    }

    /**
     * Affiche l'espace personnel (informations + historique des réservations).
     * redirige un visiteur non connecté vers /connexion.
     */
    public function compte(): View|RedirectResponse
    {
        $compteModel = $this->getCurrentCompte();
        if ($compteModel === null) {
            return redirect()->route('connexion')
                ->with('erreur', 'Connecte-toi pour accéder à ton espace Mon compte.');
        }

        $reservationsModels = $this->reservationDAO->findByCompte($compteModel->id_compte);

        // Construction de l'adresse complète
        $morceauxAdresse = [];
        if (! empty($compteModel->adresse_client)) {
            $morceauxAdresse[] = $compteModel->adresse_client;
        }
        $cpEtVille = trim(((string) $compteModel->cp_client).' '.((string) $compteModel->ville_client));
        if ($cpEtVille !== '') {
            $morceauxAdresse[] = $cpEtVille;
        }

        if (count($morceauxAdresse) > 0) {
            $adresseTexte = implode(', ', $morceauxAdresse);
        } else {
            $adresseTexte = 'Non renseignée';
        }

        if (! empty($compteModel->portable_client)) {
            $portableTexte = $compteModel->portable_client;
        } else {
            $portableTexte = 'Non renseigné';
        }

        $compte = [
            'initiales' => $compteModel->initiales(),
            'prenom' => $compteModel->pre_client,
            'nom' => $compteModel->nom_client,
            'mail' => $compteModel->mail_compte,
            'portable' => $portableTexte,
            'adresse' => $adresseTexte,
            'isAdmin' => $compteModel->admin !== null,
        ];

        $reservations = [];
        foreach ($reservationsModels as $reservation) {
            $seance = $reservation->seance;

            $titreFilm = 'Film';
            $nomCinema = 'Cinéma';
            $dateSeanceTexte = '';
            $heureSeance = '';
            $estAVenir = false;

            if ($seance !== null) {
                $heureSeance = $seance->heure_seance;
                if ($seance->film !== null) {
                    $titreFilm = $seance->film->titre_film;
                }
                if ($seance->salle !== null && $seance->salle->cinema !== null) {
                    $nomCinema = $seance->salle->cinema->nom_cinema;
                }
                if ($seance->date_seance !== null) {
                    $dateSeanceTexte = $seance->date_seance->format('d/m/Y');
                    if ($seance->date_seance->isFuture() || $seance->date_seance->isToday()) {
                        $estAVenir = true;
                    }
                }
            }

            $reservations[] = [
                'idReservation' => $reservation->id_reservation,
                'idRes' => $reservation->reference_reservation,
                'titreFil' => $titreFilm,
                'nomCin' => $nomCinema,
                'dateSea' => $dateSeanceTexte,
                'heureSea' => $heureSeance,
                'places' => $reservation->nbr_places_reservation,
                'statut' => $reservation->statut,
                'avenir' => $estAVenir,
            ];
        }

        return view('compte', [
            'compte' => $compte,
            'reservations' => $reservations,
            'connecte' => true,
        ]);
    }

    /**
     * Affiche le billet d'une réservation en vérifiant qu'elle appartient bien au client connecté.
     */
    public function billet(string $id): View|RedirectResponse
    {
        $compteConnecte = $this->getCurrentCompte();
        if ($compteConnecte === null) {
            return redirect()->route('connexion')->with('erreur', 'Connecte-toi pour consulter ton billet.');
        }

        $reservation = $this->reservationDAO->findByIdWithDetails($id);
        if ($reservation === null) {
            abort(404);
        }

        // un client ne peut consulter que ses propres billets
        if ($reservation->id_compte !== $compteConnecte->id_compte) {
            abort(403, 'Accès refusé : ce billet appartient à un autre compte.');
        }

        $seance = $reservation->seance;
        $titreFilm = 'Film';
        $nomCinema = 'Cinéma';
        $numeroSalle = 'Salle 1';
        $dateSeanceTexte = '';
        $heureSeance = '';
        $langue = 'VF';

        if ($seance !== null) {
            $heureSeance = $seance->heure_seance;
            if (! empty($seance->version)) {
                $langue = $seance->version;
            }
            if ($seance->film !== null) {
                $titreFilm = $seance->film->titre_film;
            }
            if ($seance->salle !== null) {
                $numeroSalle = $seance->salle->numero_salle;
                if ($seance->salle->cinema !== null) {
                    $nomCinema = $seance->salle->cinema->nom_cinema;
                }
            }
            if ($seance->date_seance !== null) {
                $dateSeanceTexte = $this->formatDateFr($seance->date_seance);
            }
        }

        $libelleOffre = 'Tarif standard';
        $tarifUnitaire = 0.0;
        if ($reservation->offre !== null) {
            $libelleOffre = $reservation->offre->libelle_offre;
            $tarifUnitaire = (float) $reservation->offre->tarif;
        }

        $montantTotal = $tarifUnitaire * (int) $reservation->nbr_places_reservation;

        $billet = [
            'idReservation' => $reservation->id_reservation,
            'reference' => $reservation->reference_reservation,
            'statut' => $reservation->statut,
            'titreFil' => $titreFilm,
            'nomCin' => $nomCinema,
            'numeroSal' => $numeroSalle,
            'dateSea' => $dateSeanceTexte,
            'heureSea' => $heureSeance,
            'langue' => $langue,
            'places' => $reservation->nbr_places_reservation,
            'libelleOff' => $libelleOffre,
            'total' => number_format($montantTotal, 2, ',', ' '),
            'titulaire' => trim($compteConnecte->pre_client.' '.$compteConnecte->nom_client),
            'moyenPaiement' => $reservation->moyen_paiement,
        ];

        return view('billet', ['billet' => $billet]);
    }

    // ==================== ADMINISTRATION ====================

    /**
     * Liste des films dans le panneau d'administration.
     */
    public function adminFilms(Request $request): View
    {
        $filters = [
            'q' => $request->query('q'),
            'genre' => $request->query('genre'),
            'statut' => $request->query('statut'),
        ];

        $filmsModeles = $this->filmDAO->findAllForAdmin($filters);
        $films = [];

        foreach ($filmsModeles as $film) {
            $genreTexte = ! empty($film->genre) ? $film->genre : '–';
            $dateTexte = $film->date_sortie !== null ? $film->date_sortie->format('d/m/Y') : '–';

            $films[] = [
                'idFil' => $film->id_film,
                'titreFil' => $film->titre_film,
                'genreFil' => $genreTexte,
                'dureeFil' => $film->dureeFormatee(),
                'dateSortieFil' => $dateTexte,
                'publie' => $film->publie,
            ];
        }

        $options = $this->filmDAO->getFilterOptions();

        return view('admin.films', [
            'films' => $films,
            'genres' => $options['genres'],
            'filters' => $filters,
            'admin' => true,
        ]);
    }

    /**
     * Formulaire de création ou de modification d'un film.
     */
    public function adminFilmForm(?string $id = null): View
    {
        $f = [];
        $estModification = ($id !== null);

        if ($estModification) {
            $filmModel = $this->filmDAO->findByIdWithDetails($id);
            if ($filmModel === null) {
                abort(404);
            }

            $realisateur = $filmModel->realisateurs->first();
            $nomRealisateur = '';
            if ($realisateur !== null) {
                $nomRealisateur = $realisateur->nomComplet();
            }

            $nomsActeurs = [];
            foreach ($filmModel->acteurs as $acteur) {
                $nomsActeurs[] = $acteur->nomComplet();
            }

            $dateIso = '';
            if ($filmModel->date_sortie !== null) {
                $dateIso = $filmModel->date_sortie->format('Y-m-d');
            }

            $f = [
                'idFil' => $filmModel->id_film,
                'titreFil' => $filmModel->titre_film,
                'afficheUrl' => $filmModel->afficheUrl(),
                'dateSortieIso' => $dateIso,
                'dureeFil' => $filmModel->dureeFormatee(),
                'genreFil' => $filmModel->genre,
                'nationaliteFil' => $filmModel->nationalite,
                'restrictionFil' => $filmModel->restriction,
                'langueFil' => $filmModel->langue_film,
                'realisateur' => $nomRealisateur,
                'acteurs' => $nomsActeurs,
                'synopsisFil' => $filmModel->synopsis,
                'publie' => $filmModel->publie,
            ];
        }

        return view('admin.film-form', [
            'f' => $f,
            'modifier' => $estModification,
            'admin' => true,
        ]);
    }

    /**
     * Enregistre un nouveau film créé depuis l'administration.
     */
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

        $nomAffiche = null;
        if ($request->hasFile('afficheFil')) {
            $fichier = $request->file('afficheFil');
            $nomPropre = preg_replace('/[^a-zA-Z0-9._-]/', '_', $fichier->getClientOriginalName());
            $nomAffiche = time().'_'.$nomPropre;
            $fichier->move(public_path('IMG'.DIRECTORY_SEPARATOR.'affiche film'), $nomAffiche);
        }

        $this->filmDAO->create([
            'titre_film' => $validated['titreFil'],
            'affiche_film' => $nomAffiche,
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

    /**
     * Enregistre les modifications d'un film existant.
     */
    public function adminFilmUpdate(Request $request, string $id): RedirectResponse
    {
        $film = $this->filmDAO->findById($id);
        if ($film === null) {
            abort(404);
        }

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

        $nomAffiche = $film->affiche_film;
        if ($request->hasFile('afficheFil')) {
            $fichier = $request->file('afficheFil');
            $nomPropre = preg_replace('/[^a-zA-Z0-9._-]/', '_', $fichier->getClientOriginalName());
            $nomAffiche = time().'_'.$nomPropre;
            $fichier->move(public_path('IMG'.DIRECTORY_SEPARATOR.'affiche film'), $nomAffiche);
        }

        $this->filmDAO->update($film, [
            'titre_film' => $validated['titreFil'],
            'affiche_film' => $nomAffiche,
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

    /**
     * Supprime un film depuis l'administration.
     */
    public function adminFilmDelete(string $id): RedirectResponse
    {
        $this->filmDAO->delete($id);

        return redirect()->route('admin.films')->with('succes', 'Le film a bien été supprimé.');
    }

    /**
     * Liste des cinémas dans le panneau d'administration.
     */
    public function adminCinemas(Request $request): View
    {
        $filters = [
            'q' => $request->query('q'),
            'region' => $request->query('region'),
            'statut' => $request->query('statut'),
            'tri' => 'reseau',
        ];

        $paginator = $this->cinemaDAO->searchAndPaginate($filters, 20);

        $cinemas = [];
        foreach ($paginator->items() as $cinema) {
            $cinemas[] = $this->formatCinemaCard($cinema);
        }

        return view('admin.cinemas', [
            'cinemas' => $cinemas,
            'paginator' => $paginator,
            'regions' => $this->cinemaDAO->getRegionsAvecCompteur(),
            'filters' => $filters,
            'admin' => true,
        ]);
    }

    /**
     * Formulaire de création ou de modification d'un cinéma.
     */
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
        $salles = [
            ['idSal' => '1', 'numeroSal' => 'Salle 1', 'capaciteSal' => 150],
        ];

        $estModification = ($id !== null);
        if ($estModification) {
            $cinemaModel = $this->cinemaDAO->findById($id);
            if ($cinemaModel === null) {
                abort(404);
            }

            $c = $this->formatCinemaCard($cinemaModel);

            $salles = [];
            foreach ($cinemaModel->salles as $salle) {
                $salles[] = [
                    'idSal' => $salle->id_salle,
                    'numeroSal' => $salle->numero_salle,
                    'capaciteSal' => $salle->nbr_places,
                ];
            }

            if (count($salles) === 0) {
                $salles[] = ['idSal' => '1', 'numeroSal' => 'Salle 1', 'capaciteSal' => 150];
            }
        }

        return view('admin.cinema-form', [
            'c' => $c,
            'salles' => $salles,
            'modifier' => $estModification,
            'admin' => true,
        ]);
    }

    /**
     * Enregistre un nouveau cinéma créé depuis l'administration.
     */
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

        $capacites = (array) $request->input('capaciteSal', [150]);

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
        ], $capacites);

        return redirect()->route('admin.cinemas')->with('succes', 'Le cinéma a bien été créé.');
    }

    /**
     * Enregistre les modifications d'un cinéma existant.
     */
    public function adminCinemaUpdate(Request $request, string $id): RedirectResponse
    {
        $cinema = $this->cinemaDAO->findById($id);
        if ($cinema === null) {
            abort(404);
        }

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

        $capacites = (array) $request->input('capaciteSal', []);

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
        ], $capacites);

        return redirect()->route('admin.cinemas')->with('succes', 'Le cinéma a bien été mis à jour.');
    }

    /**
     * Supprime un cinéma depuis l'administration.
     */
    public function adminCinemaDelete(string $id): RedirectResponse
    {
        $this->cinemaDAO->delete($id);

        return redirect()->route('admin.cinemas')->with('succes', 'Le cinéma a bien été supprimé.');
    }

    // ==================== FONCTIONS UTILITAIRES ====================

    /**
     * Récupère le compte actuellement connecté en session (ou null si visiteur).
     */
    private function getCurrentCompte(): ?Compte
    {
        $compteId = session('compte_id');
        if (is_string($compteId) && $compteId !== '') {
            return $this->compteDAO->findById($compteId);
        }

        return null;
    }

    /**
     * Transforme un objet Film en tableau prêt pour les cartes Blade.
     *
     * @return array<string, mixed>
     */
    private function formatFilmCard(Film $film): array
    {
        $couleurs = $film->couleursAffiche();

        $genre = 'Film';
        if (! empty($film->genre)) {
            $genre = $film->genre;
        }

        $restriction = 'Tous publics';
        if (! empty($film->restriction)) {
            $restriction = $film->restriction;
        }

        return [
            'idFil' => $film->id_film,
            'titreFil' => $film->titre_film,
            'afficheFil' => $film->affiche_film,
            'afficheUrl' => $film->afficheUrl(),
            'genreFil' => $genre,
            'dureeFil' => $film->dureeFormatee(),
            'restrictionFil' => $restriction,
            'c1' => $couleurs[0],
            'c2' => $couleurs[1],
        ];
    }

    /**
     * Transforme un objet Cinema en tableau prêt pour les cartes Blade.
     *
     * @return array<string, mixed>
     */
    private function formatCinemaCard(Cinema $cinema): array
    {
        $rue = ! empty($cinema->rue_cinema) ? $cinema->rue_cinema : 'Adresse non précisée';
        $accessibilite = ! empty($cinema->accessibilite) ? $cinema->accessibilite : 'Accessible PMR';
        $ouverture = ! empty($cinema->heure_ouverture) ? $cinema->heure_ouverture : '10:00';
        $fermeture = ! empty($cinema->heure_fermeture) ? $cinema->heure_fermeture : '23:00';
        $telephone = ! empty($cinema->tel_cinema) ? $cinema->tel_cinema : '';
        $presentation = ! empty($cinema->presentation_cinema) ? $cinema->presentation_cinema : '';

        return [
            'idCin' => $cinema->id_cinema,
            'nomCin' => $cinema->nom_cinema,
            'villeCin' => $cinema->ville_cinema,
            'depCin' => $cinema->departementLabel(),
            'regionCin' => $cinema->regionNom(),
            'rueCin' => $rue,
            'codePostalCin' => $cinema->code_postal,
            'nbSallesCin' => $cinema->nombre_salles,
            'accessibiliteCin' => $accessibilite,
            'horairesCin' => $cinema->horairesFormates(),
            'ouvertureCin' => $ouverture,
            'fermetureCin' => $fermeture,
            'ouvertCin' => (bool) $cinema->ouvert_ferme,
            'telCin' => $telephone,
            'presentationCin' => $presentation,
            'c1' => '#6a6a77',
            'c2' => '#2c2c34',
        ];
    }

    /**
     * Transforme une liste de dates YYYY-MM-DD en vignettes [Jour, Numéro, ISO].
     *
     * @param  list<string>  $dates
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function formatJours(array $dates): array
    {
        $joursNoms = ['DIM', 'LUN', 'MAR', 'MER', 'JEU', 'VEN', 'SAM'];
        $resultat = [];

        foreach ($dates as $dateIso) {
            $carbon = Carbon::parse($dateIso);
            $nomJour = $joursNoms[$carbon->dayOfWeek];
            $numeroJour = $carbon->format('d');
            $resultat[] = [$nomJour, $numeroJour, $dateIso];
        }

        return $resultat;
    }

    /**
     * Formate une date Carbon en français (ex: "18 décembre 2026").
     */
    private function formatDateFr(Carbon $date): string
    {
        $mois = [
            1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
            5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
            9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
        ];

        $nomMois = '';
        if (isset($mois[$date->month])) {
            $nomMois = $mois[$date->month];
        }

        return $date->day.' '.$nomMois.' '.$date->year;
    }

    /**
     * Reconstruit le détail de la commande (lignes et prix total) depuis la session.
     *
     * @return ?array<string, mixed>
     */
    private function buildCommandeFromSession(Request $request): ?array
    {
        $sessionData = $request->session()->get('commande_en_cours');

        $idSeance = null;
        if (is_array($sessionData) && ! empty($sessionData['id_seance'])) {
            $idSeance = (string) $sessionData['id_seance'];
        }

        if ($idSeance !== null) {
            $seanceModel = $this->seanceDAO->findByIdWithDetails($idSeance);
        } else {
            $seanceModel = Seance::query()->with(['film', 'salle.cinema'])->first();
        }

        if ($seanceModel === null || $seanceModel->film === null) {
            return null;
        }

        $places = [];
        if (is_array($sessionData) && isset($sessionData['places'])) {
            $places = (array) $sessionData['places'];
        }

        $offres = $this->offreDAO->findAll();
        $lignes = [];
        $total = 0.0;
        $totalPlaces = 0;

        $primaryOffreId = 'off-0001';
        $premiereOffre = $offres->first();
        if ($premiereOffre !== null) {
            $primaryOffreId = $premiereOffre->id_offre;
        }

        foreach ($offres as $offre) {
            $quantite = 0;
            if (isset($places[$offre->id_offre])) {
                $quantite = (int) $places[$offre->id_offre];
            }

            if ($quantite > 0) {
                if ($totalPlaces === 0) {
                    $primaryOffreId = $offre->id_offre;
                }

                $sousTotal = $quantite * (float) $offre->tarif;
                $lignes[] = [
                    'quantite' => $quantite,
                    'libelleOff' => $offre->libelle_offre,
                    'montant' => number_format($sousTotal, 2, ',', ' '),
                ];

                $total = $total + $sousTotal;
                $totalPlaces = $totalPlaces + $quantite;
            }
        }

        // Si aucune place n'a été envoyée, on met 1 place au premier tarif par défaut
        if ($totalPlaces === 0 && $premiereOffre !== null) {
            $primaryOffreId = $premiereOffre->id_offre;
            $total = (float) $premiereOffre->tarif;
            $totalPlaces = 1;
            $lignes[] = [
                'quantite' => 1,
                'libelleOff' => $premiereOffre->libelle_offre,
                'montant' => number_format($total, 2, ',', ' '),
            ];
        }

        $couleurs = $seanceModel->film->couleursAffiche();

        $nomCinema = 'CineForAll';
        $numeroSalle = 'Salle 1';
        if ($seanceModel->salle !== null) {
            $numeroSalle = $seanceModel->salle->numero_salle;
            if ($seanceModel->salle->cinema !== null) {
                $nomCinema = $seanceModel->salle->cinema->nom_cinema;
            }
        }

        $dateTexte = '';
        if ($seanceModel->date_seance !== null) {
            $dateTexte = $this->formatDateFr($seanceModel->date_seance);
        }

        $langue = 'VF';
        if (! empty($seanceModel->version)) {
            $langue = $seanceModel->version;
        }

        return [
            'idRes' => 'EN-ATTENTE',
            'idSea' => $seanceModel->id_seance,
            'primaryOffreId' => $primaryOffreId,
            'totalPlaces' => $totalPlaces,
            'titreFil' => $seanceModel->film->titre_film,
            'c1' => $couleurs[0],
            'c2' => $couleurs[1],
            'afficheUrl' => $seanceModel->film->afficheUrl(),
            'nomCin' => $nomCinema,
            'numeroSal' => $numeroSalle,
            'dateSea' => $dateTexte,
            'heureSea' => $seanceModel->heure_seance,
            'langue' => $langue,
            'lignes' => $lignes,
            'total' => number_format($total, 2, ',', ' '),
        ];
    }

    /**
     * Convertit une durée saisie (ex: "2h15" ou "135") en nombre entier de minutes.
     */
    private function parseDurationInput(string $raw): int
    {
        $texte = trim($raw);

        if (preg_match('/^(\d+)\s*h\s*(\d{0,2})$/i', $texte, $correspondances)) {
            $heures = (int) $correspondances[1];
            $minutes = 0;
            if (! empty($correspondances[2])) {
                $minutes = (int) $correspondances[2];
            }

            return ($heures * 60) + $minutes;
        }

        $chiffresUniquement = preg_replace('/\D+/', '', $texte);
        $minutesTotal = (int) $chiffresUniquement;

        if ($minutesTotal > 0) {
            return $minutesTotal;
        }

        return 120;
    }
}
