@extends('layouts.app')
@section('titre', $cinema['nomCin'])
@push('styles') <link rel="stylesheet" href="{{ asset('css/seances.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('accueil') }}">Accueil</a> › <a href="{{ route('cinemas') }}">Cinémas</a> › <span>{{ $cinema['nomCin'] }}</span></nav>
    <h1>{{ $cinema['nomCin'] }}</h1>
    <div class="cinema-infos">
      <span>{{ $cinema['rueCin'] }}, {{ $cinema['codePostalCin'] }} {{ $cinema['villeCin'] }}</span>
      <span>{{ $cinema['horairesCin'] }}</span>
      <span class="etiquette">{{ $cinema['nbSallesCin'] }} salles</span>
      <span class="etiquette">{{ $cinema['accessibiliteCin'] }}</span>
    </div>
    <div class="seances-filtres">
      <div class="champ"><label class="sr-only" for="cinema">Changer de cinéma</label>
        <select id="cinema" name="cinema">@foreach ($cinemas as $c)<option @selected($c['idCin'] === $cinema['idCin'])>{{ $c['nomCin'] }}</option>@endforeach</select></div>
      <div class="jours" role="tablist" aria-label="Jours">
        @foreach ($jours as $i => $j)
          <a class="jour @if($i === 0) actif @endif" href="#">{{ $j[0] }}<strong>{{ $j[1] }}</strong></a>
        @endforeach
      </div>
      <div class="champ"><label class="sr-only" for="version">Version</label><select id="version"><option>Toutes les versions</option><option>VF</option><option>VOSTFR</option></select></div>
    </div>
  </div>
</div>
<section class="liste-films conteneur">
  <div class="section-tete"><h2>À l’affiche aujourd’hui</h2><span class="gris">{{ count($programme) }} films · lundi 10 novembre 2026</span></div>
  @foreach ($programme as $p)
    <article class="film-ligne">
      <div class="mini-affiche" style="--c1:{{ $p['film']['c1'] }};--c2:{{ $p['film']['c2'] }}"></div>
      <div class="film-ligne-infos">
        <div class="film-ligne-titre">
          <div><h3>{{ $p['film']['titreFil'] }}</h3><p>{{ $p['film']['genreFil'] }} · {{ $p['film']['dureeFil'] }} · {{ $p['film']['restrictionFil'] }}</p></div>
          <a class="lien-rouge" href="{{ route('film', $p['film']['idFil']) }}">Voir la fiche →</a>
        </div>
        @foreach ($p['versions'] as $version => $seances)
          <div class="version">
            <span>{{ $version }}</span>
            <div class="horaires">
              @foreach ($seances as $s)
                {{-- places = capacité de la salle − places déjà réservées pour la séance (calculé côté back) --}}
                <a class="horaire @if($s['places'] === 0) horaire-complet @elseif($s['places'] < 10) horaire-bientot @endif" href="{{ route('reservation', $s['idSea']) }}">
                  <strong>{{ $s['heureSea'] }}</strong>
                  <span>Salle {{ $s['salle'] }} · @if($s['places'] === 0) Complet @else {{ $s['places'] }} places @endif</span>
                </a>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    </article>
  @endforeach
  <p class="regle-places">Places affichées = capacité de la salle − places déjà réservées pour la séance. « Complet » à 0 place, « Dernières places » sous 10 places.</p>
</section>
@endsection
