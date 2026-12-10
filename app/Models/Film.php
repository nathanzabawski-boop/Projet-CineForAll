<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Film extends Model
{
    protected $table = 'film';

    protected $primaryKey = 'id_film';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_film',
        'titre_film',
        'affiche_film',
        'date_sortie',
        'synopsis',
        'genre',
        'duree',
        'nationalite',
        'restriction',
        'langue_film',
        'publie',
    ];

    protected function casts(): array
    {
        return [
            'date_sortie' => 'date',
            'duree' => 'integer',
            'publie' => 'boolean',
        ];
    }

    /**
     * Un film peut avoir un ou plusieurs réalisateurs.
     */
    public function realisateurs(): BelongsToMany
    {
        return $this->belongsToMany(Realisateur::class, 'film_realisateur', 'id_film', 'id_real');
    }

    /**
     * Un film possède plusieurs acteurs.
     */
    public function acteurs(): BelongsToMany
    {
        return $this->belongsToMany(Acteur::class, 'film_acteur', 'id_film', 'id_acteur');
    }

    /**
     * Un film est projeté lors de plusieurs séances.
     */
    public function seances(): HasMany
    {
        return $this->hasMany(Seance::class, 'id_film', 'id_film');
    }

    /**
     * Un film peut recevoir plusieurs avis de spectateurs.
     */
    public function avis(): HasMany
    {
        return $this->hasMany(AvisNote::class, 'id_film', 'id_film');
    }

    /**
     * Transforme une durée en minutes (ex: 156) en texte lisible (ex: "2h36").
     */
    public function dureeFormatee(): string
    {
        $minutes = (int) $this->duree;
        if ($minutes < 1) {
            $minutes = 1;
        }

        $heures = intdiv($minutes, 60);
        $resteMinutes = $minutes % 60;

        return sprintf('%dh%02d', $heures, $resteMinutes);
    }

    /**
     * Cherche l'image de l'affiche du film dans le dossier "public/IMG/affiche film/".
     * Retourne son URL si elle existe, sinon null.
     */
    public function afficheUrl(): ?string
    {
        $dossier = public_path('IMG'.DIRECTORY_SEPARATOR.'affiche film');

        if (! is_dir($dossier)) {
            return null;
        }

        // 1. On regarde d'abord si le nom exact enregistré en base existe dans le dossier
        $nomFichierBase = trim((string) $this->affiche_film);
        if ($nomFichierBase !== '') {
            $cheminExact = $dossier.DIRECTORY_SEPARATOR.$nomFichierBase;
            if (is_file($cheminExact)) {
                return asset('IMG/affiche%20film/'.rawurlencode($nomFichierBase));
            }
        }

        // 2. Sinon, on parcourt les images du dossier pour trouver la meilleure correspondance
        $fichiers = scandir($dossier);
        if ($fichiers === false) {
            return null;
        }

        $cibles = [];
        if ($nomFichierBase !== '') {
            $cibleFichier = $this->nettoyerTextePourComparaison($nomFichierBase);
            if ($cibleFichier !== '') {
                $cibles[] = $cibleFichier;
            }
        }

        $cibleTitre = $this->nettoyerTextePourComparaison((string) $this->titre_film);
        if ($cibleTitre !== '') {
            $cibles[] = $cibleTitre;
        }

        $extensionsAutorisees = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $meilleurFichier = null;
        $meilleurScore = 0.0;

        foreach ($fichiers as $fichier) {
            if ($fichier === '.' || $fichier === '..') {
                continue;
            }

            $cheminComplet = $dossier.DIRECTORY_SEPARATOR.$fichier;
            if (! is_file($cheminComplet)) {
                continue;
            }

            $extension = strtolower(pathinfo($fichier, PATHINFO_EXTENSION));
            if (! in_array($extension, $extensionsAutorisees, true)) {
                continue;
            }

            $nomNettoye = $this->nettoyerTextePourComparaison($fichier);
            if ($nomNettoye === '') {
                continue;
            }

            foreach ($cibles as $cible) {
                if ($nomNettoye === $cible) {
                    return asset('IMG/affiche%20film/'.rawurlencode($fichier));
                }

                $pourcentage = 0.0;
                similar_text($nomNettoye, $cible, $pourcentage);

                if ($pourcentage >= 85.0 && $pourcentage > $meilleurScore) {
                    $meilleurScore = $pourcentage;
                    $meilleurFichier = $fichier;
                }
            }
        }

        if ($meilleurFichier !== null) {
            return asset('IMG/affiche%20film/'.rawurlencode($meilleurFichier));
        }

        return null;
    }

    /**
     * Retourne deux couleurs pour dessiner un fond dégradé si le film n'a pas d'affiche.
     *
     * @return array{0: string, 1: string}
     */
    public function couleursAffiche(): array
    {
        $palettes = [
            ['#e8a84a', '#4a2a1a'],
            ['#2a5a3a', '#1a2a1a'],
            ['#1a6a8a', '#2a1a4a'],
            ['#4a6a4a', '#2a2a1a'],
            ['#1a3a5a', '#0a1a2a'],
            ['#c8501e', '#2a1a3a'],
            ['#3a7ab8', '#a82a2a'],
            ['#e8b830', '#c85a2a'],
            ['#b81a2a', '#3a1a2a'],
            ['#7a2a1a', '#2a1a1a'],
        ];

        $nombrePalettes = count($palettes);
        $index = abs(crc32((string) $this->id_film)) % $nombrePalettes;

        return $palettes[$index];
    }

    /**
     * Met un texte en minuscules sans accents ni espaces pour comparer facilement deux noms.
     */
    private function nettoyerTextePourComparaison(string $valeur): string
    {
        $sansExtension = pathinfo($valeur, PATHINFO_FILENAME);
        $minuscule = mb_strtolower($sansExtension);

        $sansAccent = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $minuscule);
        if ($sansAccent !== false) {
            $minuscule = $sansAccent;
        }

        $resultat = preg_replace('/[^a-z0-9]+/', '', $minuscule);
        if ($resultat === null) {
            return '';
        }

        return $resultat;
    }
}
