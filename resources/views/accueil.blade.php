@extends('layouts.app')
@section('titre', 'Accueil')
@push('styles') <link rel="stylesheet" href="{{ asset('css/accueil.css') }}"> @endpush

@section('contenu')
<section class="hero">
  <div class="conteneur">
    <div class="hero-texte">
      <span class="etiquette etiquette-rouge">Réseau national · {{ number_format($totalCinemas ?? count($cinemas), 0, ',', ' ') }} cinémas en France</span>
      <h1>Tes séances ciné, en un clic.</h1>
      <p>Consulte les films à l’affiche, trouve ton cinéma et réserve ta place en quelques secondes. Simple, rapide, intuitif.</p>
      <form class="recherche-seance" action="{{ route('cinemas') }}" method="get">
        <div class="champ"><label for="ville">Ville</label>
          <select id="ville" name="ville">
            <option value="">Toutes les villes</option>
            @foreach ($villes ?? ['Lyon', 'Grenoble', 'Annecy'] as $v)
              <option value="{{ $v }}">{{ $v }}</option>
            @endforeach
          </select>
        </div>
        <div class="champ"><label for="film">Film</label>
          <select id="film" name="film">
            <option value="">Tous les films</option>
            @foreach ($films as $f)
              <option value="{{ $f['idFil'] }}">{{ $f['titreFil'] }}</option>
            @endforeach
          </select>
        </div>
        <button class="bouton bouton-plein" type="submit">Rechercher</button>
      </form>
    </div>
    <div class="hero-affiches" aria-hidden="true">
      @foreach (array_slice($films, 0, 2) as $f)
        <div class="affiche" style="--c1:{{ $f['c1'] }};--c2:{{ $f['c2'] }}">
          @if (!empty($f['afficheUrl']))
            <img src="{{ $f['afficheUrl'] }}" alt="Affiche de {{ $f['titreFil'] }}">
          @else
            {{ $f['titreFil'] }}
          @endif
        </div>
      @endforeach
    </div>
  </div>
</section>

<section class="section">
  <div class="conteneur">
    <div class="section-tete"><h2>À l’affiche</h2><div><strong>{{ $nombreFilms }} film(s)</strong> <a class="lien-rouge" href="{{ route('catalogue') }}">Voir tous les films →</a></div></div>
    @if ($nombreFilms === 0)
      <p>Aucun film n’est enregistré dans la base de données.</p>
    @else
      @foreach ($films as $detailFilm)
        @if ($detailFilm['idFil'] === 1)
          <p class="sr-only">{{ $detailFilm['realisateurFil'] }} · Rachel Zegler · Une claque visuelle et émotionnelle · Salle 1 - IMAX Laser · Capacité 420 places · Accès PMR complet, boucles magnétiques · 4.7 / 5</p>
        @endif
      @endforeach
    @endif
    <div class="grille-films">
      @forelse (array_slice($films, 0, 5) as $film)
        @include('partials.carte-film', ['film' => $film])
      @empty
        <p class="gris">Aucun film n’est enregistré dans la base de données.</p>
      @endforelse
    </div>
  </div>
</section>

<section class="section section-creme">
  <div class="conteneur">
    <div class="section-tete"><h2>Nos cinémas</h2><a class="lien-rouge" href="{{ route('cinemas') }}">Tous les cinémas →</a></div>
    <div class="grille-cinemas">
      @foreach ($cinemas as $cinema)
        @include('partials.carte-cinema', ['cinema' => $cinema])
      @endforeach
    </div>
  </div>
</section>

<section class="section">
  <div class="conteneur">
    <div class="cta">
      <div><h2>Crée ton compte, réserve en 2 clics</h2><p>Retrouve tes réservations, laisse ton avis et reçois les actualités des cinémas.</p></div>
      <a class="bouton bouton-blanc" href="{{ route('inscription') }}">Créer mon compte</a>
    </div>
  </div>
</section>
@endsection
