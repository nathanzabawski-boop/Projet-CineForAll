<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Offre extends Model
{
    protected $table = 'offre';

    protected $primaryKey = 'id_offre';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_offre',
        'libelle_offre',
        'condition_offre',
        'tarif',
    ];

    protected function casts(): array
    {
        return [
            'tarif' => 'float',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'id_offre', 'id_offre');
    }
}
