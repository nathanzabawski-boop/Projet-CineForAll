<?php

namespace App\DAO;

use App\Models\Seance;
use Illuminate\Database\Eloquent\Collection;

class SeanceDAO
{
    public function findByIdWithDetails(string $idSeance): ?Seance
    {
        return Seance::query()
            ->with(['film', 'salle.cinema'])
            ->find($idSeance);
    }

    /**
     * Retourne les séances d'un cinéma (filtrables par date et version).
     *
     * @return Collection<int, Seance>
     */
    public function findByCinema(string $idCinema, ?string $date = null, ?string $version = null): Collection
    {
        $query = Seance::query()
            ->with(['film', 'salle.cinema'])
            ->whereHas('salle', function ($q) use ($idCinema): void {
                $q->where('id_cinema', $idCinema);
            });

        if (! empty($date)) {
            $query->whereDate('date_seance', $date);
        }

        if (! empty($version) && in_array($version, ['VF', 'VOSTFR'], true)) {
            $query->where('version', $version);
        }

        return $query->orderBy('date_seance')->orderBy('heure_seance')->get();
    }

    /**
     * Retourne les séances d'un film (optionnellement filtrées par cinéma et date).
     *
     * @return Collection<int, Seance>
     */
    public function findByFilm(string $idFilm, ?string $idCinema = null, ?string $date = null): Collection
    {
        $query = Seance::query()
            ->with(['salle.cinema'])
            ->where('id_film', $idFilm);

        if (! empty($idCinema)) {
            $query->whereHas('salle', function ($q) use ($idCinema): void {
                $q->where('id_cinema', $idCinema);
            });
        }

        if (! empty($date)) {
            $query->whereDate('date_seance', $date);
        }

        return $query->orderBy('date_seance')->orderBy('heure_seance')->get();
    }

    /**
     * Retourne les dates distinctes où des séances existent (pour la barre de jours).
     *
     * @return list<string>
     */
    public function getDatesDisponibles(?string $idCinema = null, ?string $idFilm = null): array
    {
        $query = Seance::query()->select('date_seance')->distinct();

        if (! empty($idCinema)) {
            $query->whereHas('salle', function ($q) use ($idCinema): void {
                $q->where('id_cinema', $idCinema);
            });
        }

        if (! empty($idFilm)) {
            $query->where('id_film', $idFilm);
        }

        return $query->orderBy('date_seance')
            ->limit(7)
            ->pluck('date_seance')
            ->map(static fn ($d): string => is_string($d) ? substr($d, 0, 10) : $d->format('Y-m-d'))
            ->values()
            ->all();
    }

    /**
     * Décrémente atomiquement le nombre de places disponibles d'une séance.
     */
    public function decrementPlaces(string $idSeance, int $places): bool
    {
        return Seance::query()
            ->where('id_seance', $idSeance)
            ->where('nbr_places_disponibles', '>=', $places)
            ->decrement('nbr_places_disponibles', $places) > 0;
    }
}
