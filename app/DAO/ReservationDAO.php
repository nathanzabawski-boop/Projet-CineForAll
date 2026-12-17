<?php

namespace App\DAO;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ReservationDAO
{
    public function __construct(private readonly SeanceDAO $seanceDAO) {}

    /**
     * Retourne l'historique des réservations d'un compte.
     *
     * @return Collection<int, Reservation>
     */
    public function findByCompte(string $idCompte): Collection
    {
        return Reservation::query()
            ->with(['seance.film', 'seance.salle.cinema', 'offre'])
            ->where('id_compte', $idCompte)
            ->orderByDesc('date_reservation')
            ->get();
    }

    /**
     * Retourne une réservation avec tous les détails nécessaires à l'affichage du billet.
     */
    public function findByIdWithDetails(string $idReservation): ?Reservation
    {
        return Reservation::query()
            ->with(['seance.film', 'seance.salle.cinema', 'offre', 'compte'])
            ->find($idReservation);
    }

    /**
     * Enregistre une réservation en base et met à jour les places disponibles de la séance.
     */
    public function createReservation(
        string $idCompte,
        string $idSeance,
        string $idOffre,
        int $nbrPlaces,
        string $moyenPaiement
    ): Reservation {
        return DB::transaction(function () use ($idCompte, $idSeance, $idOffre, $nbrPlaces, $moyenPaiement): Reservation {
            $decremented = $this->seanceDAO->decrementPlaces($idSeance, $nbrPlaces);

            if (! $decremented) {
                throw new RuntimeException('Nombre de places disponibles insuffisant pour cette séance.');
            }

            $reference = 'RES-'.date('Y').'-'.strtoupper(Str::random(6));

            return Reservation::query()->create([
                'id_reservation' => 'res-'.Str::lower(Str::random(8)),
                'reference_reservation' => $reference,
                'id_compte' => $idCompte,
                'id_seance' => $idSeance,
                'id_offre' => $idOffre,
                'date_reservation' => now()->toDateString(),
                'nbr_places_reservation' => $nbrPlaces,
                'statut' => 'Confirmée',
                'moyen_paiement' => $moyenPaiement,
            ]);
        });
    }
}
