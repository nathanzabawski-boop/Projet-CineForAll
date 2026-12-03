<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Admin extends Model
{
    protected $table = 'admin';

    protected $primaryKey = 'id_admin';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_admin',
        'nom_admin',
        'pre_admin',
        'mail_admin',
        'portable_admin',
        'identifiant_admin',
        'mdp_admin',
    ];

    protected $hidden = [
        'mdp_admin',
    ];

    public function compte(): BelongsTo
    {
        return $this->belongsTo(Compte::class, 'id_admin', 'id_compte');
    }
}
