<?php

namespace App\DAO;

use App\Models\Admin;
use App\Models\Compte;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompteDAO
{
    /**
     * Recherche un compte par son identifiant.
     */
    public function findById(string $idCompte): ?Compte
    {
        return Compte::query()->with('admin')->find($idCompte);
    }

    /**
     * Recherche un compte par son adresse e-mail (en minuscules).
     */
    public function findByEmail(string $email): ?Compte
    {
        $emailNettoye = trim(strtolower($email));

        return Compte::query()
            ->with('admin')
            ->where('mail_compte', $emailNettoye)
            ->first();
    }

    /**
     * Retourne le compte de démonstration par défaut (Léa Dupont) si personne n'est connecté.
     */
    public function findDefaultCompte(): ?Compte
    {
        $compteParDefaut = Compte::query()->with('admin')->where('id_compte', 'cpt-0001')->first();

        if ($compteParDefaut !== null) {
            return $compteParDefaut;
        }

        return Compte::query()->with('admin')->first();
    }

    /**
     * Vérifie l'e-mail et le mot de passe d'un utilisateur (client ou administrateur).
     */
    public function authenticate(string $email, string $password): ?Compte
    {
        $compte = $this->findByEmail($email);

        if ($compte === null) {
            return null;
        }

        if (Hash::check($password, $compte->mdp_compte)) {
            return $compte;
        }

        if ($compte->admin !== null && Hash::check($password, $compte->admin->mdp_admin)) {
            return $compte;
        }

        return null;
    }

    /**
     * Crée un nouveau compte client avec mot de passe chiffré (bcrypt).
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): Compte
    {
        $actualites = false;
        if (! empty($data['actualites'])) {
            $actualites = true;
        }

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
            'actualites' => $actualites,
        ]);
    }

    /**
     * Indique si le compte correspond à un administrateur.
     */
    public function isAdmin(string $idCompte): bool
    {
        return Admin::query()->where('id_admin', $idCompte)->exists();
    }
}
