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
        <input id="q" name="q" type="search" placeholder="Rechercher une ville, un cinéma, un code postal…" value="{{ request('q') }}"></div>
      <div class="champ"><label class="sr-only" for="region">Région</label><select id="region" name="region"><option>Régions</option><option>Auvergne-Rhône-Alpes</option></select></div>
      <div class="champ"><label class="sr-only" for="pmr">Accessibilité</label><select id="pmr" name="pmr"><option>Accessibilité PMR</option><option>Accessible PMR</option></select></div>
      <div class="champ"><label class="sr-only" for="tri">Trier</label><select id="tri" name="tri"><option>Trier par : Ville</option><option>Trier par : Nom</option></select></div>
    </form>
    <div class="puces">
      <a class="puce actif" href="#">Tous <small>{{ count($cinemas) }}</small></a>
      @foreach ($departements as $nom => $nb) <a class="puce" href="#">{{ $nom }} <small>{{ $nb }}</small></a> @endforeach
    </div>
  </div>
</div>
<section class="section">
  <div class="conteneur">
    <div class="cinemas-resultats"><h2>Tous les cinémas</h2><span class="gris">{{ count($cinemas) }} résultats</span></div>
    <div class="grille-cinemas">
      @foreach ($cinemas as $cinema) @include('partials.carte-cinema', ['cinema' => $cinema]) @endforeach
    </div>
  </div>
</section>
@endsection
