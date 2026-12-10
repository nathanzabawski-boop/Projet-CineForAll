@extends('layouts.app')
@section('titre', 'Cinémas')
@push('styles') <link rel="stylesheet" href="{{ asset('css/cinemas.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('accueil') }}">Accueil</a> › <span>Cinémas</span></nav>
    <h1>Nos cinémas</h1>
    <form class="filtres" action="{{ route('cinemas') }}" method="get" role="search">
      <div class="champ champ-large"><label class="sr-only" for="q">Rechercher</label>
        <input id="q" name="q" type="search" placeholder="Rechercher une ville, un cinéma, un code postal…" value="{{ $filters['q'] ?? '' }}">
      </div>
      <div class="champ"><label class="sr-only" for="departement">Département</label>
        <select id="departement" name="departement" onchange="this.form.submit()">
          <option value="">Tous les départements</option>
          @foreach ($departements as $dep)
            <option value="{{ $dep['code'] }}" @selected(($filters['departement'] ?? '') === $dep['code'])>{{ $dep['nom'] }} ({{ $dep['code'] }})</option>
          @endforeach
        </select>
      </div>
      <div class="champ"><label class="sr-only" for="pmr">Accessibilité</label>
        <select id="pmr" name="pmr" onchange="this.form.submit()">
          <option value="">Accessibilité PMR</option>
          <option value="pmr" @selected(($filters['pmr'] ?? '') === 'pmr')>Accessible PMR</option>
        </select>
      </div>
      <div class="champ"><label class="sr-only" for="tri">Trier</label>
        <select id="tri" name="tri" onchange="this.form.submit()">
          <option value="reseau" @selected(($filters['tri'] ?? 'reseau') === 'reseau')>Trier par : Réseau CineForAll</option>
          <option value="ville" @selected(($filters['tri'] ?? '') === 'ville')>Trier par : Ville</option>
          <option value="nom" @selected(($filters['tri'] ?? '') === 'nom')>Trier par : Nom</option>
          <option value="salles" @selected(($filters['tri'] ?? '') === 'salles')>Trier par : Nb de salles</option>
        </select>
      </div>
    </form>
    <div class="puces">
      <a class="puce @if(empty($filters['departement'])) actif @endif" href="{{ route('cinemas') }}">Tous <small>{{ number_format($totalCinemas, 0, ',', ' ') }}</small></a>
      @foreach ($departements as $dep)
        <a class="puce @if(($filters['departement'] ?? '') === $dep['code']) actif @endif" href="{{ route('cinemas', array_filter(array_merge($filters, ['departement' => $dep['code']]))) }}">{{ $dep['nom'] }} <small>{{ $dep['count'] }}</small></a>
      @endforeach
    </div>
  </div>
</div>
<section class="section">
  <div class="conteneur">
    <div class="cinemas-resultats">
      <h2>Tous les cinémas</h2>
      <span class="gris">{{ number_format($paginator->total(), 0, ',', ' ') }} résultats (page {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }})</span>
    </div>
    <div class="grille-cinemas">
      @forelse ($cinemas as $cinema)
        @include('partials.carte-cinema', ['cinema' => $cinema])
      @empty
        <p class="gris">Aucun cinéma ne correspond à ta recherche.</p>
      @endforelse
    </div>
    @if ($paginator->lastPage() > 1)
      <nav class="pagination" aria-label="Pagination" style="margin-top:32px;display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
        @if ($paginator->onFirstPage())
          <span class="bouton bouton-contour">‹ Précédent</span>
        @else
          <a class="bouton bouton-contour" href="{{ $paginator->previousPageUrl() }}">‹ Précédent</a>
        @endif
        @for ($p = max(1, $paginator->currentPage() - 2); $p <= min($paginator->lastPage(), $paginator->currentPage() + 2); $p++)
          <a class="bouton {{ $p === $paginator->currentPage() ? 'bouton-plein' : 'bouton-contour' }}" href="{{ $paginator->url($p) }}">{{ $p }}</a>
        @endfor
        @if ($paginator->hasMorePages())
          <a class="bouton bouton-contour" href="{{ $paginator->nextPageUrl() }}">Suivant ›</a>
        @else
          <span class="bouton bouton-contour">Suivant ›</span>
        @endif
      </nav>
    @endif
  </div>
</section>
@endsection
