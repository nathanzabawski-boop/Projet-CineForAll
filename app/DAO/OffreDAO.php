<?php

namespace App\DAO;

use App\Models\Offre;
use Illuminate\Database\Eloquent\Collection;

class OffreDAO
{
    /**
     * @return Collection<int, Offre>
     */
    public function findAll(): Collection
    {
        return Offre::query()->orderBy('id_offre')->get();
    }

    public function findById(string $idOffre): ?Offre
    {
        return Offre::query()->find($idOffre);
    }
}
