@extends('layouts.app')
@section('titre', 'Films')
@push('styles') <link rel="stylesheet" href="{{ asset('css/catalogue.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur catalogue-filtres">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('accueil') }}">Accueil</a> › <span>Films</span></nav>
    <h1>Tous les films</h1>
    <p class="bandeau-sous-titre">{{ $totalFilms }} films au catalogue · filtre par genre, nationalité ou langue.</p>
    <form class="filtres" action="{{ route('catalogue') }}" method="get" role="search">
      <div class="champ champ-large"><label class="sr-only" for="q">Rechercher</label>
        <input id="q" name="q" type="search" placeholder="Rechercher un film, un acteur, un réalisateur…" value="{{ $filters['q'] ?? '' }}">
      </div>
      <div class="champ"><label class="sr-only" for="genre">Genre</label>
        <select id="genre" name="genre" onchange="this.form.submit()">
          <option value="">Genre</option>
          @foreach ($options['genres'] as $g)
            <option value="{{ $g }}" @selected(($filters['genre'] ?? '') === $g)>{{ $g }}</option>
          @endforeach
        </select>
      </div>
      <div class="champ"><label class="sr-only" for="nationalite">Nationalité</label>
        <select id="nationalite" name="nationalite" onchange="this.form.submit()">
          <option value="">Nationalité</option>
          @foreach ($options['nationalites'] as $n)
            <option value="{{ $n }}" @selected(($filters['nationalite'] ?? '') === $n)>{{ $n }}</option>
          @endforeach
        </select>
      </div>
      <div class="champ"><label class="sr-only" for="restriction">Restriction</label>
        <select id="restriction" name="restriction" onchange="this.form.submit()">
          <option value="">Restriction</option>
          @foreach ($options['restrictions'] as $r)
            <option value="{{ $r }}" @selected(($filters['restriction'] ?? '') === $r)>{{ $r }}</option>
          @endforeach
        </select>
      </div>
      <div class="champ"><label class="sr-only" for="langue">Langue</label>
        <select id="langue" name="langue" onchange="this.form.submit()">
          <option value="">Langue</option>
          @foreach ($options['langues'] as $l)
            <option value="{{ $l }}" @selected(($filters['langue'] ?? '') === $l)>{{ $l }}</option>
          @endforeach
        </select>
      </div>
      <div class="champ"><label class="sr-only" for="tri">Trier</label>
        <select id="tri" name="tri" onchange="this.form.submit()">
          <option value="date" @selected(($filters['tri'] ?? 'date') === 'date')>Trier par : Sortie récente</option>
          <option value="titre" @selected(($filters['tri'] ?? '') === 'titre')>Trier par : Titre (A-Z)</option>
          <option value="note" @selected(($filters['tri'] ?? '') === 'note')>Trier par : Mieux notés</option>
          <option value="duree" @selected(($filters['tri'] ?? '') === 'duree')>Trier par : Durée</option>
        </select>
      </div>
    </form>
    <div class="puces">
      <a class="puce @if(empty($filters['genre'])) actif @endif" href="{{ route('catalogue') }}">Tous</a>
      @foreach ($options['genres'] as $g)
        <a class="puce @if(($filters['genre'] ?? '') === $g) actif @endif" href="{{ route('catalogue', array_filter(array_merge($filters, ['genre' => $g]))) }}">{{ $g }}</a>
      @endforeach
    </div>
  </div>
</div>
<section class="catalogue-liste">
  <div class="conteneur">
    <div class="grille-films">
      @forelse ($films as $film)
        @include('partials.carte-film', ['film' => $film])
      @empty
        <p class="gris">Aucun film ne correspond à tes critères de recherche.</p>
      @endforelse
    </div>
    @if ($paginator->lastPage() > 1)
      <nav class="pagination" aria-label="Pagination">
        @if ($paginator->onFirstPage())
          <span>‹</span>
        @else
          <a href="{{ $paginator->previousPageUrl() }}">‹</a>
        @endif
        @for ($p = 1; $p <= $paginator->lastPage(); $p++)
          <a class="@if($p === $paginator->currentPage()) actif @endif" href="{{ $paginator->url($p) }}">{{ $p }}</a>
        @endfor
        @if ($paginator->hasMorePages())
          <a href="{{ $paginator->nextPageUrl() }}">›</a>
        @else
          <span>›</span>
        @endif
      </nav>
    @endif
  </div>
</section>
@endsection
