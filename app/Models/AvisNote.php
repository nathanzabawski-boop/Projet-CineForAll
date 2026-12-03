<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AvisNote extends Model
{
    protected $table = 'avisnote';

    protected $primaryKey = 'id_avis';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_avis',
        'id_film',
        'id_compte',
        'note_spectateur',
        'avis_spectateur',
        'date_avis',
    ];

    protected function casts(): array
    {
        return [
            'note_spectateur' => 'integer',
            'date_avis' => 'date',
        ];
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class, 'id_film', 'id_film');
    }

    public function compte(): BelongsTo
    {
        return $this->belongsTo(Compte::class, 'id_compte', 'id_compte');
    }
}
