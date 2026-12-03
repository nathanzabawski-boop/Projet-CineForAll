<?php

namespace App\DAO;

use App\Models\Admin;
use App\Models\Compte;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompteDAO
{
    public function findById(string $idCompte): ?Compte
    {
        return Compte::query()->with('admin')->find($idCompte);
    }

    public function findByEmail(string $email): ?Compte
    {
        return Compte::query()->with('admin')->where('mail_compte', trim(strtolower($email)))->first();
    }

    /**
     * Retourne le compte par défaut (Léa Dupont) si aucun utilisateur n'est connecté en session.
     */
    public function findDefaultCompte(): ?Compte
    {
        return Compte::query()->with('admin')->where('id_compte', 'cpt-0001')->first()
            ?? Compte::query()->with('admin')->first();
    }

    /**
     * Authentifie un utilisateur (client ou admin) par e-mail et mot de passe.
     */
    public function authenticate(string $email, string $password): ?Compte
    {
        $compte = $this->findByEmail($email);

        if (! $compte) {
            return null;
        }

        if (Hash::check($password, $compte->mdp_compte)) {
            return $compte;
        }

        if ($compte->admin && Hash::check($password, $compte->admin->mdp_admin)) {
            return $compte;
        }

        return null;
    }

    /**
     * Inscrit un nouveau client dans la table `compte`.
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): Compte
    {
        return Compte::query()->create([
            'id_compte' => 'cpt-'.Str::lower(Str::random(8)),
            'mail_compte' => trim(strtolower((string) $data['mail_compte'])),
            'mdp_compte' => Hash::make((string) $data['mdp_compte']),
            'nom_client' => trim((string) $data['nom_client']),
            'pre_client' => trim((string) $data['pre_client']),
            'adresse_client' => $data['adresse_client'] ?? null,
            'ville_client' => $data['ville_client'] ?? null,
            'cp_client' => $data['cp_client'] ?? null,
            'portable_client' => $data['portable_client'] ?? null,
            'date_naissance_client' => $data['date_naissance_client'] ?? null,
            'actualites' => (bool) ($data['actualites'] ?? false),
        ]);
    }

    public function isAdmin(string $idCompte): bool
    {
        return Admin::query()->where('id_admin', $idCompte)->exists();
    }
}
