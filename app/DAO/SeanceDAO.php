<?php

namespace App\DAO;

use App\Models\Seance;
use Illuminate\Database\Eloquent\Collection;

class SeanceDAO
{
    /**
     * Retourne une séance avec son film, sa salle et son cinéma.
     */
    public function findByIdWithDetails(string $idSeance): ?Seance
    {
        return Seance::query()
            ->with(['film', 'salle.cinema'])
            ->find($idSeance);
    }

    /**
     * Retourne toutes les séances d'un cinéma (avec filtres optionnels par date et version).
     *
     * @return Collection<int, Seance>
     */
    public function findByCinema(string $idCinema, ?string $date = null, ?string $version = null): Collection
    {
        $query = Seance::query()
            ->with(['film', 'salle.cinema'])
            ->whereHas('salle', function ($reqSalle) use ($idCinema): void {
                $reqSalle->where('id_cinema', $idCinema);
            });

        if (! empty($date)) {
            $query->whereDate('date_seance', $date);
        }

        if ($version === 'VF' || $version === 'VOSTFR') {
            $query->where('version', $version);
        }

        return $query->orderBy('date_seance')->orderBy('heure_seance')->get();
    }

    /**
     * Retourne toutes les séances d'un film (avec filtres optionnels par cinéma et date).
     *
     * @return Collection<int, Seance>
     */
    public function findByFilm(string $idFilm, ?string $idCinema = null, ?string $date = null): Collection
    {
        $query = Seance::query()
            ->with(['salle.cinema'])
            ->where('id_film', $idFilm);

        if (! empty($idCinema)) {
            $query->whereHas('salle', function ($reqSalle) use ($idCinema): void {
                $reqSalle->where('id_cinema', $idCinema);
            });
        }

        if (! empty($date)) {
            $query->whereDate('date_seance', $date);
        }

        return $query->orderBy('date_seance')->orderBy('heure_seance')->get();
    }

    /**
     * Retourne la liste des dates (format YYYY-MM-DD) où des séances sont programmées.
     *
     * @return list<string>
     */
    public function getDatesDisponibles(?string $idCinema = null, ?string $idFilm = null): array
    {
        $query = Seance::query()->select('date_seance')->distinct();

        if (! empty($idCinema)) {
            $query->whereHas('salle', function ($reqSalle) use ($idCinema): void {
                $reqSalle->where('id_cinema', $idCinema);
            });
        }

        if (! empty($idFilm)) {
            $query->where('id_film', $idFilm);
        }

        $datesBrutes = $query->orderBy('date_seance')->limit(7)->pluck('date_seance');
        $datesFormatees = [];

        foreach ($datesBrutes as $date) {
            if (is_string($date)) {
                $datesFormatees[] = substr($date, 0, 10);
            } else {
                $datesFormatees[] = $date->format('Y-m-d');
            }
        }

        return $datesFormatees;
    }

    /**
     * Retire un nombre de places disponibles si la salle a encore assez de places.
     */
    public function decrementPlaces(string $idSeance, int $places): bool
    {
        $lignesModifiees = Seance::query()
            ->where('id_seance', $idSeance)
            ->where('nbr_places_disponibles', '>=', $places)
            ->decrement('nbr_places_disponibles', $places);

        return $lignesModifiees > 0;
    }
}
