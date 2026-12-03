<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $table = 'reservation';

    protected $primaryKey = 'id_reservation';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_reservation',
        'reference_reservation',
        'id_compte',
        'id_seance',
        'id_offre',
        'date_reservation',
        'nbr_places_reservation',
        'statut',
        'moyen_paiement',
    ];

    protected function casts(): array
    {
        return [
            'date_reservation' => 'date',
            'nbr_places_reservation' => 'integer',
        ];
    }

    public function compte(): BelongsTo
    {
        return $this->belongsTo(Compte::class, 'id_compte', 'id_compte');
    }

    public function seance(): BelongsTo
    {
        return $this->belongsTo(Seance::class, 'id_seance', 'id_seance');
    }

    public function offre(): BelongsTo
    {
        return $this->belongsTo(Offre::class, 'id_offre', 'id_offre');
    }
}
