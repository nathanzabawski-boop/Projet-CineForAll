@extends('layouts.app')
@section('titre', $film['titreFil'])
@push('styles') <link rel="stylesheet" href="{{ asset('css/film.css') }}"> @endpush

@section('contenu')
<section class="fiche-hero">
  <div class="conteneur">
    <div class="affiche" style="--c1:{{ $film['c1'] }};--c2:{{ $film['c2'] }}"></div>
    <div class="fiche-infos">
      <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('catalogue') }}">Films</a> › <span>{{ $film['titreFil'] }}</span></nav>
      <div class="puces">
        @foreach (explode(', ', $film['genreFil']) as $g)<span class="etiquette etiquette-sombre">{{ $g }}</span>@endforeach
        <span class="etiquette etiquette-rouge">{{ $film['restrictionFil'] }}</span>
      </div>
      <h1>{{ $film['titreFil'] }}</h1>
      <div class="fiche-meta">
        <div><small>Date de sortie</small><strong>{{ $film['dateSortieFil'] }}</strong></div>
        <div><small>Durée</small><strong>{{ $film['dureeFil'] }}</strong></div>
        <div><small>Nationalité</small><strong>{{ $film['nationaliteFil'] }}</strong></div>
        <div><small>Langue</small><strong>{{ $film['langueFil'] }}</strong></div>
      </div>
      <div class="fiche-note"><span class="etoiles" aria-hidden="true">★★★★★</span><strong>4,6 / 5</strong><span>· 1 248 avis</span></div>
      <p class="fiche-synopsis">{{ $film['synopsisFil'] }}</p>
      <div class="fiche-boutons">
        <a class="bouton bouton-blanc" href="#seances">Réserver une séance</a>
        <a class="bouton bouton-contour" href="#">Voir la bande-annonce</a>
      </div>
    </div>
  </div>
</section>

<section class="section" id="seances">
  <div class="conteneur seances-bloc">
    <h2>Séances</h2>
    <div class="seances-filtres">
      <div class="champ"><label class="sr-only" for="cinema">Cinéma</label><select id="cinema"><option>CineForAll Lyon Part-Dieu</option><option>CineForAll Grenoble Europole</option></select></div>
    </div>
    <div class="jours">
      @foreach ($jours as $i => $j)<a class="jour @if($i === 0) actif @endif" href="#">{{ $j[0] }}<strong>{{ $j[1] }}</strong></a>@endforeach
    </div>
    @foreach ($versions as $version => $seances)
      <div class="version"><span class="gris">{{ $version }}</span>
        <div class="horaires">
          @foreach ($seances as $s)
            <a class="horaire @if($s['places'] < 10) horaire-bientot @endif" href="{{ route('reservation', $s['idSea']) }}">
              <strong>{{ $s['heureSea'] }}</strong><span>Salle {{ $s['salle'] }} · {{ $s['places'] }} pl.</span>
            </a>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
</section>

<section class="section section-creme">
  <div class="conteneur distribution">
    <h2>Réalisateur &amp; distribution</h2>
    <div class="realisateur">
      <span class="avatar-grand">{{ $film['realisateur']['initiales'] }}</span>
      <div><small>Réalisateur</small><h3>{{ $film['realisateur']['nom'] }}</h3><p>{{ $film['realisateur']['bio'] }}</p></div>
    </div>
    <div class="acteurs">
      @foreach ($film['acteurs'] as $a)
        <div class="acteur"><span class="avatar-grand" style="--c1:{{ $a['c1'] }};--c2:{{ $a['c2'] }}">{{ $a['initiales'] }}</span><strong>{{ $a['nom'] }}</strong><span>{{ $a['role'] }}</span></div>
      @endforeach
    </div>
  </div>
</section>

<section class="section">
  <div class="conteneur">
    <h2 style="margin-bottom:28px">Avis des spectateurs</h2>
    <div class="avis-grille">
      <div class="avis-score"><strong>4,6</strong><span>NOTE</span><small>1 248 avis</small></div>
      <div class="avis-liste">
        @foreach ($avis as $a)
          <article class="avis-carte">
            <span class="avatar" aria-hidden="true">{{ $a['initiales'] }}</span>
            <div class="avis-carte-corps">
              <div class="avis-carte-tete"><div><strong>{{ $a['nom'] }}</strong><small>{{ $a['dateAvi'] }}</small></div><b>{{ $a['noteAvi'] }}/5</b></div>
              <p>{{ $a['avisAvi'] }}</p>
            </div>
          </article>
        @endforeach
      </div>
    </div>
  </div>
</section>
@endsection
