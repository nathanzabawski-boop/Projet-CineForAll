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

    /**
     * Vérifie si un client a déjà publié un avis sur un film donné (règle CFA-AVI-001).
     */
    public function clientADejaNote(string $idFilm, string $idCompte): bool
    {
        return AvisNote::query()
            ->where('id_film', $idFilm)
            ->where('id_compte', $idCompte)
            ->exists();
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
