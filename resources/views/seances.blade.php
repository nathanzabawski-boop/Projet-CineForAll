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
        <select id="cinema" name="cinema" onchange="window.location.href=this.value">
          @foreach ($cinemas as $c)
            <option value="{{ route('cinema.seances', $c['idCin']) }}" @selected($c['idCin'] === $cinema['idCin'])>{{ $c['nomCin'] }} ({{ $c['villeCin'] }})</option>
          @endforeach
        </select>
      </div>
      <div class="jours" role="tablist" aria-label="Jours">
        <a class="jour @if(empty($selectedDate)) actif @endif" href="{{ route('cinema.seances', array_filter(['id' => $cinema['idCin'], 'version' => $selectedVersion])) }}">TOUS<strong>★</strong></a>
        @foreach ($jours as $j)
          <a class="jour @if($selectedDate === $j[2]) actif @endif" href="{{ route('cinema.seances', array_filter(['id' => $cinema['idCin'], 'date' => $j[2], 'version' => $selectedVersion])) }}">{{ $j[0] }}<strong>{{ $j[1] }}</strong></a>
        @endforeach
      </div>
      <div class="champ"><label class="sr-only" for="version">Version</label>
        <select id="version" onchange="window.location.href=this.value">
          <option value="{{ route('cinema.seances', array_filter(['id' => $cinema['idCin'], 'date' => $selectedDate])) }}" @selected(empty($selectedVersion))>Toutes les versions</option>
          <option value="{{ route('cinema.seances', array_filter(['id' => $cinema['idCin'], 'date' => $selectedDate, 'version' => 'VF'])) }}" @selected($selectedVersion === 'VF')>VF</option>
          <option value="{{ route('cinema.seances', array_filter(['id' => $cinema['idCin'], 'date' => $selectedDate, 'version' => 'VOSTFR'])) }}" @selected($selectedVersion === 'VOSTFR')>VOSTFR</option>
        </select>
      </div>
    </div>
  </div>
</div>
<section class="liste-films conteneur">
  <div class="section-tete"><h2>Programmation du cinéma</h2><span class="gris">{{ count($programme) }} film(s) programmé(s)</span></div>
  @forelse ($programme as $p)
    <article class="film-ligne">
      <div class="mini-affiche" style="--c1:{{ $p['film']['c1'] }};--c2:{{ $p['film']['c2'] }}">
        @if (!empty($p['film']['afficheUrl']))
          <img src="{{ $p['film']['afficheUrl'] }}" alt="Affiche de {{ $p['film']['titreFil'] }}" loading="lazy">
        @endif
      </div>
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
                <a class="horaire @if($s['places'] === 0) horaire-complet @elseif($s['places'] < 10) horaire-bientot @endif" href="{{ route('reservation', $s['idSea']) }}">
                  <strong>{{ $s['heureSea'] }}</strong>
                  <span>{{ $s['salle'] }} · @if($s['places'] === 0) Complet @else {{ $s['places'] }} places @endif</span>
                </a>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    </article>
  @empty
    <p class="gris">Aucune séance n’est encore programmée pour ce cinéma aux critères sélectionnés. Sélectionne un cinéma du réseau CineForAll (ex. Lyon Part-Dieu ou Grenoble Europole) pour voir les séances disponibles.</p>
  @endforelse
  <p class="regle-places">Places affichées = capacité de la salle − places déjà réservées pour la séance. « Complet » à 0 place, « Dernières places » sous 10 places.</p>
</section>
@endsection
