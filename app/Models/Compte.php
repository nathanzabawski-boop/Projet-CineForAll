<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Compte extends Model
{
    protected $table = 'compte';

    protected $primaryKey = 'id_compte';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_compte',
        'mail_compte',
        'mdp_compte',
        'nom_client',
        'pre_client',
        'adresse_client',
        'ville_client',
        'cp_client',
        'portable_client',
        'date_naissance_client',
        'actualites',
    ];

    protected $hidden = [
        'mdp_compte',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance_client' => 'date',
            'actualites' => 'boolean',
        ];
    }

    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class, 'id_admin', 'id_compte');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'id_compte', 'id_compte');
    }

    public function avis(): HasMany
    {
        return $this->hasMany(AvisNote::class, 'id_compte', 'id_compte');
    }

    public function initiales(): string
    {
        $p = mb_strtoupper(mb_substr((string) $this->pre_client, 0, 1));
        $n = mb_strtoupper(mb_substr((string) $this->nom_client, 0, 1));

        return $p.$n;
    }

    public function nomCourt(): string
    {
        $initialeNom = mb_strtoupper(mb_substr((string) $this->nom_client, 0, 1));

        return trim($this->pre_client.' '.$initialeNom.'.');
    }
}
