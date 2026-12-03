<?php

namespace App\Models;

use Database\Factories\FilmFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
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
    'id_real',
])]
class Film extends Model
{
    /** @use HasFactory<FilmFactory> */
    use HasFactory;

    protected $table = 'film';

    protected $primaryKey = 'id_film';

    public $incrementing = false;

    public $timestamps = false;
}
