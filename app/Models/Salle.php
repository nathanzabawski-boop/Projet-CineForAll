<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    protected $table = 'salle';

    protected $primaryKey = 'id_salle';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_salle',
        'id_cinema',
        'numero_salle',
        'nbr_places',
    ];

    protected function casts(): array
    {
        return [
            'nbr_places' => 'integer',
        ];
    }

    public function cinema(): BelongsTo
    {
        return $this->belongsTo(Cinema::class, 'id_cinema', 'id_cinema');
    }

    public function seances(): HasMany
    {
        return $this->hasMany(Seance::class, 'id_salle', 'id_salle');
    }
}
