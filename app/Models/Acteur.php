<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Acteur extends Model
{
    protected $table = 'acteur';

    protected $primaryKey = 'id_acteur';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_acteur',
        'nom_acteur',
        'pre_acteur',
        'pays_acteur',
        'presentation_acteur',
    ];

    public function films(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'film_acteur', 'id_acteur', 'id_film');
    }

    public function nomComplet(): string
    {
        return trim($this->pre_acteur.' '.$this->nom_acteur);
    }

    public function initiales(): string
    {
        return mb_strtoupper(mb_substr((string) $this->pre_acteur, 0, 1).mb_substr((string) $this->nom_acteur, 0, 1));
    }
}
