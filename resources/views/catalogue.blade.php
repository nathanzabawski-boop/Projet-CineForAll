@extends('layouts.app')
@section('titre', 'Films')
@push('styles') <link rel="stylesheet" href="{{ asset('css/catalogue.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur catalogue-filtres">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('accueil') }}">Accueil</a> › <span>Films</span></nav>
    <h1>Tous les films</h1>
    <p class="bandeau-sous-titre">124 films au catalogue · filtre par genre, nationalité ou langue.</p>
    <form class="filtres" action="{{ route('catalogue') }}" method="get" role="search">
      <div class="champ champ-large"><label class="sr-only" for="q">Rechercher</label>
        <input id="q" name="q" type="search" placeholder="Rechercher un film, un acteur, un réalisateur…" value="{{ request('q') }}"></div>
      @foreach (['genre' => 'Genre', 'nationalite' => 'Nationalité', 'restriction' => 'Restriction', 'langue' => 'Langue', 'tri' => 'Trier par : Popularité'] as $nom => $lib)
        <div class="champ"><label class="sr-only" for="{{ $nom }}">{{ $lib }}</label><select id="{{ $nom }}" name="{{ $nom }}"><option>{{ $lib }}</option></select></div>
      @endforeach
    </form>
    <div class="puces">
      <a class="puce actif" href="#">Tous</a>
      @foreach (['Action', 'Animation', 'Aventure', 'Comédie', 'Drame', 'Fantastique', 'Policier', 'Romance', 'Science-fiction', 'Thriller'] as $g)
        <a class="puce" href="#">{{ $g }}</a>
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
        <p>Aucun film n’est enregistré dans la base de données.</p>
      @endforelse
    </div>
    <nav class="pagination" aria-label="Pagination">
      <a href="#">‹</a><a class="actif" href="#">1</a><a href="#">2</a><a href="#">3</a><a href="#">…</a><a href="#">5</a><a href="#">›</a>
    </nav>
  </div>
</section>
@endsection
