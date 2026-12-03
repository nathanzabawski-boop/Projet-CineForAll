<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Realisateur extends Model
{
    protected $table = 'realisateur';

    protected $primaryKey = 'id_real';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_real',
        'nom_real',
        'pre_real',
        'date_naissance_real',
        'presentation_real',
        'prochaine_sortie_real',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance_real' => 'date',
        ];
    }

    public function films(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'film_realisateur', 'id_real', 'id_film');
    }

    public function nomComplet(): string
    {
        return trim($this->pre_real.' '.$this->nom_real);
    }

    public function initiales(): string
    {
        return mb_strtoupper(mb_substr((string) $this->pre_real, 0, 1).mb_substr((string) $this->nom_real, 0, 1));
    }
}
