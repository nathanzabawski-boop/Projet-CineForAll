<?php

namespace App\Http\Controllers;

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
        $base = [
            ['Dune : Troisième partie', 'Science-fiction', '2h36', '-13', '#e8a84a', '#4a2a1a'],
            ['Angry Birds : La grande envolée', 'Aventure, Comédie', '1h35', 'Tout public', '#c8501e', '#2a1a3a'],
            ['I Play Rocky', 'Drame', '2h05', 'Tout public', '#3a7ab8', '#a82a2a'],
            ['Kaamelott : Deuxième volet (Partie 2)', 'Aventure, Drame, Historique', '2h18', '-12', '#4a6a4a', '#2a2a1a'],
            ['Godzilla Minus Zero', 'Action', '2h15', '-12', '#1a3a5a', '#0a1a2a'],
            ['Hunger Games : Lever de soleil sur la moisson', 'Science-fiction', '2h37', '-12', '#2a5a3a', '#1a2a1a'],
            ['Marsupilami', 'Aventure, Comédie', '1h50', 'Tout public', '#e8b830', '#c85a2a'],
            ['The Vélociraptor', 'Action, Comédie, Horreur', '1h45', '-12', '#7a2a1a', '#2a1a1a'],
            ['Le Diable s’habille en Prada 2', 'Comédie, Drame', '1h59', 'Tout public', '#b81a2a', '#3a1a2a'],
            ['Avatar : fire and ash', 'Science-fiction', '3h17', 'Tout public', '#1a6a8a', '#2a1a4a'],
        ];
        $films = [];
        foreach ($base as $i => $b) {
            $films[] = ['idFil' => $i + 1, 'titreFil' => $b[0], 'genreFil' => $b[1], 'dureeFil' => $b[2],
                        'restrictionFil' => $b[3], 'c1' => $b[4], 'c2' => $b[5]];
        }
        return $films;
    }

    private function getCinemas(): array
    {
        $base = [
            ['Bourg-en-Bresse', 'Bourg-en-Bresse', 'Ain · 01', '01000', 6, 'Accessible PMR'],
            ['Oyonnax', 'Oyonnax', 'Ain · 01', '01100', 3, 'Accessible PMR'],
            ['Annonay', 'Annonay', 'Ardèche · 07', '07100', 2, 'Accès PMR partiel'],
            ['Aubenas', 'Aubenas', 'Ardèche · 07', '07200', 4, 'Accessible PMR'],
            ['Valence Pôle 2', 'Valence', 'Drôme · 26', '26000', 5, 'Accessible PMR'],
            ['Grenoble Europole', 'Grenoble', 'Isère · 38', '38000', 6, 'Accessible PMR'],
            ['Vienne Centre', 'Vienne', 'Isère · 38', '38200', 4, 'Accessible PMR'],
            ['Saint-Étienne Châteaucreux', 'Saint-Étienne', 'Loire · 42', '42000', 7, 'Accessible PMR'],
            ['Lyon Part-Dieu', 'Lyon', 'Rhône · 69', '69003', 8, 'Accessible PMR'],
            ['Villeurbanne Gratte-Ciel', 'Villeurbanne', 'Rhône · 69', '69100', 6, 'Accessible PMR'],
            ['Chambéry Curial', 'Chambéry', 'Savoie · 73', '73000', 4, 'Accessible PMR'],
            ['Annecy Centre', 'Annecy', 'Haute-Savoie · 74', '74000', 5, 'Accessible PMR'],
        ];
        $cinemas = [];
        foreach ($base as $i => $b) {
            $cinemas[] = [
                'idCin' => $i + 1, 'nomCin' => 'CineForAll ' . $b[0], 'villeCin' => $b[1], 'depCin' => $b[2],
                'rueCin' => ($i + 1) . ' rue Exemple', 'codePostalCin' => $b[3], 'nbSallesCin' => $b[4],
                'accessibiliteCin' => $b[5], 'horairesCin' => 'Ouvert 7j/7 · 9h30 – 23h30',
                'ouvertureCin' => '09:30', 'fermetureCin' => '23:30', 'ouvertCin' => true,
                'telCin' => '04 00 00 00 00', 'presentationCin' => 'Texte de présentation du cinéma.',
                'c1' => '#6a6a77', 'c2' => '#2c2c34',
            ];
        }
        return $cinemas;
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
        foreach ($this->offres() as $o) {
            $q = (int) ($places[$o['idOff']] ?? 0);
            if ($q > 0) {
                $lignes[] = ['quantite' => $q, 'libelleOff' => $o['libelleOff'], 'montant' => number_format($q * $o['prix'], 2, ',', ' ')];
                $total += $q * $o['prix'];
            }
        }
        if (!$lignes) { // aucune place envoyée : exemple de démonstration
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
        return view('accueil', ['films' => $films, 'cinemas' => [$cinemas[8], $cinemas[5], $cinemas[11]]]);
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
        $cinema = $cinemas[($id ?? 9) - 1] ?? abort(404);
        $films = $this->films();
        $programme = [
            ['film' => $films[0], 'versions' => ['VF' => [$this->seance(1, '14:00', 3, 118), $this->seance(2, '17:15', 3, 64), $this->seance(3, '20:30', 3, 42), $this->seance(4, '22:50', 1, 6)],
                                                 'VOSTFR' => [$this->seance(5, '21:00', 5, 0)]]],
            ['film' => $films[1], 'versions' => ['VF' => [$this->seance(6, '17:00', 2, 86), $this->seance(7, '20:30', 1, 12)],
                                                 'VOSTFR' => [$this->seance(8, '19:15', 4, 55)]]],
            ['film' => $films[2], 'versions' => ['VF' => [$this->seance(9, '15:30', 6, 92), $this->seance(10, '18:10', 6, 71), $this->seance(11, '20:45', 6, 30)]]],
            ['film' => $films[5], 'versions' => ['VF' => [$this->seance(12, '16:00', 7, 140), $this->seance(13, '19:30', 7, 88)],
                                                 'VOSTFR' => [$this->seance(14, '22:00', 7, 120)]]],
        ];
        return view('seances', ['cinema' => $cinema, 'cinemas' => $cinemas, 'jours' => $this->jours(), 'programme' => $programme]);
    }

    public function catalogue()
    {
        return view('catalogue', ['films' => $this->films()]);
    }

    public function film(int $id)
    {
        $film = $this->films()[$id - 1] ?? abort(404);
        $film += [
            'dateSortieFil' => '18 décembre 2026', 'nationaliteFil' => 'Américaine', 'langueFil' => 'VF · VOSTFR',
            'synopsisFil' => 'Synopsis du film : quelques lignes qui résument l’histoire sans en dévoiler la fin.',
            'realisateur' => ['initiales' => 'DV', 'nom' => 'Prénom Nom', 'bio' => 'Né en 1967 · Prochaine sortie : titre à venir (2028)'],
            'acteurs' => [
                ['initiales' => 'TC', 'nom' => 'Acteur Un', 'role' => 'Rôle Un', 'c1' => '#7a3a8a', 'c2' => '#e8a84a'],
                ['initiales' => 'Z', 'nom' => 'Acteur Deux', 'role' => 'Rôle Deux', 'c1' => '#3a5a3a', 'c2' => '#e8a84a'],
                ['initiales' => 'RP', 'nom' => 'Acteur Trois', 'role' => 'Rôle Trois', 'c1' => '#8a3a1a', 'c2' => '#d8a84a'],
                ['initiales' => 'FP', 'nom' => 'Acteur Quatre', 'role' => 'Rôle Quatre', 'c1' => '#2a6a4a', 'c2' => '#c85a2a'],
            ],
        ];
        $versions = [
            'VF' => [$this->seance(1, '14:00', 3, 118), $this->seance(2, '17:15', 3, 64), $this->seance(3, '20:30', 1, 12), $this->seance(4, '22:45', 3, 6)],
            'VOSTFR' => [$this->seance(5, '19:00', 2, 38), $this->seance(6, '21:45', 2, 55)],
        ];
        $avis = [
            ['initiales' => 'LM', 'nom' => 'Lucas M.', 'dateAvi' => '3 novembre 2026', 'noteAvi' => '4,5', 'avisAvi' => 'Texte de l’avis du spectateur.'],
            ['initiales' => 'IM', 'nom' => 'Inès D.', 'dateAvi' => '30 octobre 2026', 'noteAvi' => '3', 'avisAvi' => 'Texte de l’avis du spectateur.'],
            ['initiales' => 'KB', 'nom' => 'Karim B.', 'dateAvi' => '28 octobre 2026', 'noteAvi' => '5', 'avisAvi' => 'Texte de l’avis du spectateur.'],
        ];
        return view('film', ['film' => $film, 'jours' => $this->jours(), 'versions' => $versions, 'avis' => $avis]);
    }

    public function offres()
    {
        return view('offres', ['offres' => $this->offres()]);
    }

    /* ---------- Réservation ---------- */

    public function reservation(int $id)
    {
        $f = $this->films()[0];
        $seance = ['idSea' => $id, 'idCin' => 9, 'titreFil' => $f['titreFil'], 'dureeFil' => $f['dureeFil'], 'c1' => $f['c1'], 'c2' => $f['c2'],
                   'dateSea' => 'Lundi 10 novembre 2026', 'heureSea' => '20:30', 'langue' => 'VF',
                   'nomCin' => 'CineForAll Lyon Part-Dieu', 'numeroSal' => 1, 'placesDisponiblesSea' => 12];
        return view('reservation', ['seance' => $seance, 'offres' => $this->offres(), 'connecte' => true]);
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
        return view('admin.cinemas', ['cinemas' => array_slice($this->cinemas(), 0, 6), 'admin' => true]);
    }

    public function adminCinemaForm(int $id)
    {
        $c = $this->cinemas()[$id - 1] ?? abort(404);
        $salles = [];
        foreach ([240, 180, 160, 120] as $i => $cap) {
            $salles[] = ['numeroSal' => $i + 1, 'capaciteSal' => $cap];
        }
        return view('admin.cinema-form', ['c' => $c, 'salles' => $salles, 'admin' => true]);
    }
}
