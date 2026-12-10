<?php

namespace App\DAO;

use App\Models\AvisNote;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class AvisDAO
{
    /**
     * @return Collection<int, AvisNote>
     */
    public function findByFilm(string $idFilm): Collection
    {
        return AvisNote::query()
            ->with('compte')
            ->where('id_film', $idFilm)
            ->orderByDesc('date_avis')
            ->get();
    }

    public function create(string $idFilm, string $idCompte, int $note, string $commentaire): AvisNote
    {
        return AvisNote::query()->create([
            'id_avis' => 'avi-'.Str::lower(Str::random(8)),
            'id_film' => $idFilm,
            'id_compte' => $idCompte,
            'note_spectateur' => max(1, min(5, $note)),
            'avis_spectateur' => trim($commentaire),
            'date_avis' => now()->toDateString(),
        ]);
    }
}
