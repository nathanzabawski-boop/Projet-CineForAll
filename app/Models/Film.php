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

    public function realisateurs(): BelongsToMany
    {
        return $this->belongsToMany(Realisateur::class, 'film_realisateur', 'id_film', 'id_real');
    }

    public function acteurs(): BelongsToMany
    {
        return $this->belongsToMany(Acteur::class, 'film_acteur', 'id_film', 'id_acteur');
    }

    public function seances(): HasMany
    {
        return $this->hasMany(Seance::class, 'id_film', 'id_film');
    }

    public function avis(): HasMany
    {
        return $this->hasMany(AvisNote::class, 'id_film', 'id_film');
    }

    public function dureeFormatee(): string
    {
        $minutes = max(1, (int) $this->duree);
        $heures = intdiv($minutes, 60);
        $reste = $minutes % 60;

        return sprintf('%dh%02d', $heures, $reste);
    }

    /**
     * Retourne l'URL publique de l'affiche du film si un fichier correspondant existe
     * dans `public/IMG/affiche film/`, ou null pour afficher le dégradé par défaut.
     */
    public function afficheUrl(): ?string
    {
        $directory = public_path('IMG'.DIRECTORY_SEPARATOR.'affiche film');

        if (! is_dir($directory)) {
            return null;
        }

        $candidate = trim((string) $this->affiche_film);

        if ($candidate !== '' && is_file($directory.DIRECTORY_SEPARATOR.$candidate)) {
            return asset('IMG/affiche%20film/'.rawurlencode($candidate));
        }

        $files = scandir($directory) ?: [];
        $normalize = static function (string $value): string {
            $value = mb_strtolower(pathinfo($value, PATHINFO_FILENAME));
            $trans = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($trans !== false) {
                $value = $trans;
            }

            return preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
        };

        $targets = array_values(array_filter([
            $candidate !== '' ? $normalize($candidate) : '',
            $normalize((string) $this->titre_film),
        ]));

        $bestFile = null;
        $bestPercent = 0.0;

        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || ! is_file($directory.DIRECTORY_SEPARATOR.$file)) {
                continue;
            }

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                continue;
            }

            $normFile = $normalize($file);
            if ($normFile === '') {
                continue;
            }

            foreach ($targets as $target) {
                if ($normFile === $target) {
                    return asset('IMG/affiche%20film/'.rawurlencode($file));
                }

                similar_text($normFile, $target, $percent);
                if ($percent >= 85.0 && $percent > $bestPercent) {
                    $bestPercent = $percent;
                    $bestFile = $file;
                }
            }
        }

        if ($bestFile !== null) {
            return asset('IMG/affiche%20film/'.rawurlencode($bestFile));
        }

        return null;
    }

    /**
     * Retourne un dégradé de couleurs déterministe pour l'affiche fallback.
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

        $index = abs(crc32((string) $this->id_film)) % count($palettes);

        return $palettes[$index];
    }
}
