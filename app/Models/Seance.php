<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seance extends Model
{
    protected $table = 'seance';

    protected $primaryKey = 'id_seance';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_seance',
        'id_film',
        'id_salle',
        'id_admin',
        'date_seance',
        'heure_seance',
        'duree_seance',
        'version',
        'nbr_places_disponibles',
    ];

    protected function casts(): array
    {
        return [
            'date_seance' => 'date',
            'duree_seance' => 'integer',
            'nbr_places_disponibles' => 'integer',
        ];
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class, 'id_film', 'id_film');
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class, 'id_salle', 'id_salle');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'id_seance', 'id_seance');
    }
}
