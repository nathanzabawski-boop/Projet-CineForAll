@extends('layouts.app')
@section('titre', 'Gestion des cinémas')
@push('styles') <link rel="stylesheet" href="{{ asset('css/admin.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><span>Administration</span> › <span>Cinémas</span></nav>
    <div class="bandeau-titre"><h1>Gestion des cinémas</h1><a class="bouton bouton-plein" href="{{ route('admin.cinemas.creer') }}">Nouveau cinéma</a></div>
    <p class="bandeau-droits">Zone réservée aux administrateurs : {{ number_format($paginator->total(), 0, ',', ' ') }} cinéma(s) en base de données.</p>
  </div>
</div>
<div class="conteneur admin-contenu">
  @if (session('succes'))
    <p style="color:#157347;margin-bottom:16px;font-weight:600;">{{ session('succes') }}</p>
  @endif
  <form class="barre-outils" action="{{ route('admin.cinemas') }}" method="get">
    <div class="champ champ-large"><label class="sr-only" for="q">Rechercher</label><input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Rechercher un cinéma, une ville, un code postal…"></div>
    <div class="champ"><label class="sr-only" for="departement">Département</label>
      <select id="departement" name="departement" onchange="this.form.submit()">
        <option value="">Département</option>
        @foreach ($departements as $dep)
          <option value="{{ $dep['code'] }}" @selected(($filters['departement'] ?? '') === $dep['code'])>{{ $dep['nom'] }} ({{ $dep['code'] }})</option>
        @endforeach
      </select>
    </div>
    <div class="champ"><label class="sr-only" for="statut">Statut</label>
      <select id="statut" name="statut" onchange="this.form.submit()">
        <option value="">Statut</option>
        <option value="ouvert" @selected(($filters['statut'] ?? '') === 'ouvert')>Ouvert</option>
        <option value="ferme" @selected(($filters['statut'] ?? '') === 'ferme')>Fermé</option>
      </select>
    </div>
  </form>
  <table class="tableau">
    <thead><tr><th>Nom</th><th>Ville</th><th>Salles</th><th>Horaires</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
      @forelse ($cinemas as $c)
        <tr>
          <td>{{ $c['nomCin'] }}</td><td>{{ $c['villeCin'] }} ({{ $c['codePostalCin'] }})</td><td>{{ $c['nbSallesCin'] }}</td><td>{{ $c['ouvertureCin'] }} – {{ $c['fermetureCin'] }}</td>
          <td><span class="statut {{ $c['ouvertCin'] ? 'statut-ok' : 'statut-brouillon' }}">{{ $c['ouvertCin'] ? 'Ouvert' : 'Fermé' }}</span></td>
          <td class="actions-ligne">
            <a href="{{ route('admin.cinemas.modifier', $c['idCin']) }}">Modifier</a>
            <form action="{{ route('admin.cinemas.delete', $c['idCin']) }}" method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce cinéma ?')">
              @csrf
              <button type="submit" class="discret" style="background:none;border:none;cursor:pointer;padding:0;font:inherit;">Supprimer</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="gris">Aucun cinéma trouvé.</td></tr>
      @endforelse
    </tbody>
  </table>
  @if ($paginator->lastPage() > 1)
    <div style="margin-top:24px;display:flex;gap:8px;justify-content:center;">
      @if (!$paginator->onFirstPage())
        <a class="bouton bouton-contour" href="{{ $paginator->previousPageUrl() }}">‹ Précédent</a>
      @endif
      <span class="gris" style="align-self:center;">Page {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
      @if ($paginator->hasMorePages())
        <a class="bouton bouton-contour" href="{{ $paginator->nextPageUrl() }}">Suivant ›</a>
      @endif
    </div>
  @endif
</div>
@endsection
