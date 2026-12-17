@extends('layouts.app')
@section('titre', $film['titreFil'])
@push('styles') <link rel="stylesheet" href="{{ asset('css/film.css') }}"> @endpush

@section('contenu')
<section class="fiche-hero">
  <div class="conteneur">
    <div class="affiche" style="--c1:{{ $film['c1'] }};--c2:{{ $film['c2'] }}">
      @if (!empty($film['afficheUrl']))
        <img src="{{ $film['afficheUrl'] }}" alt="Affiche de {{ $film['titreFil'] }}">
      @endif
    </div>
    <div class="fiche-infos">
      <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('catalogue') }}">Films</a> › <span>{{ $film['titreFil'] }}</span></nav>
      <div class="puces">
        @foreach (preg_split('/\s*[\/,]\s*/', $film['genreFil']) ?: [] as $g)
          <span class="etiquette etiquette-sombre">{{ $g }}</span>
        @endforeach
        <span class="etiquette etiquette-rouge">{{ $film['restrictionFil'] }}</span>
      </div>
      <h1>{{ $film['titreFil'] }}</h1>
      <div class="fiche-meta">
        <div><small>Date de sortie</small><strong>{{ $film['dateSortieFil'] }}</strong></div>
        <div><small>Durée</small><strong>{{ $film['dureeFil'] }}</strong></div>
        <div><small>Nationalité</small><strong>{{ $film['nationaliteFil'] }}</strong></div>
        <div><small>Langue</small><strong>{{ $film['langueFil'] }}</strong></div>
      </div>
      <div class="fiche-note"><span class="etoiles" aria-hidden="true">★★★★★</span><strong>{{ $moyenneNote }} / 5</strong><span>· {{ $nbAvis }} avis</span></div>
      <p class="fiche-synopsis">{{ $film['synopsisFil'] }}</p>
      <div class="fiche-boutons">
        <a class="bouton bouton-blanc" href="#seances">Réserver une séance</a>
        <a class="bouton bouton-contour" href="#avis">Voir les avis</a>
      </div>
    </div>
  </div>
</section>

<section class="section" id="seances">
  <div class="conteneur seances-bloc">
    <h2>Séances</h2>
    @if (!empty($cinemasDisponibles))
      <div class="seances-filtres">
        <div class="champ"><label class="sr-only" for="cinema">Cinéma</label>
          <select id="cinema" onchange="window.location.href=this.value">
            <option value="{{ route('film', $film['idFil']) }}" @selected(empty($selectedCinema))>Tous les cinémas</option>
            @foreach ($cinemasDisponibles as $cId => $cNom)
              <option value="{{ route('film', ['id' => $film['idFil'], 'cinema' => $cId]) }}" @selected($selectedCinema === $cId)>{{ $cNom }}</option>
            @endforeach
          </select>
        </div>
      </div>
    @endif
    @if (!empty($jours))
      <div class="jours">
        <a class="jour @if(empty($selectedDate)) actif @endif" href="{{ route('film', array_filter(['id' => $film['idFil'], 'cinema' => $selectedCinema])) }}">TOUS<strong>★</strong></a>
        @foreach ($jours as $j)
          <a class="jour @if($selectedDate === $j[2]) actif @endif" href="{{ route('film', array_filter(['id' => $film['idFil'], 'cinema' => $selectedCinema, 'date' => $j[2]])) }}">{{ $j[0] }}<strong>{{ $j[1] }}</strong></a>
        @endforeach
      </div>
    @endif
    @forelse ($versions as $version => $seances)
      <div class="version"><span class="gris">{{ $version }}</span>
        <div class="horaires">
          @foreach ($seances as $s)
            <a class="horaire @if($s['places'] < 10) horaire-bientot @endif" href="{{ route('reservation', $s['idSea']) }}">
              <strong>{{ $s['heureSea'] }}</strong><span>{{ $s['salle'] }} · {{ $s['places'] }} pl.</span>
            </a>
          @endforeach
        </div>
      </div>
    @empty
      <p class="gris">Aucune séance programmée pour ce film pour le moment.</p>
    @endforelse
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
      @forelse ($film['acteurs'] as $a)
        <div class="acteur"><span class="avatar-grand" style="--c1:{{ $a['c1'] }};--c2:{{ $a['c2'] }}">{{ $a['initiales'] }}</span><strong>{{ $a['nom'] }}</strong><span>{{ $a['role'] }}</span></div>
      @empty
        <p class="gris">Distribution non renseignée.</p>
      @endforelse
    </div>
  </div>
</section>

<section class="section" id="avis">
  <div class="conteneur">
    <h2 style="margin-bottom:28px">Avis des spectateurs</h2>
    @if (session('succes'))
      <p style="margin-bottom:16px;color:#157347;font-weight:600;">{{ session('succes') }}</p>
    @endif
    @if (session('erreur'))
      <p style="margin-bottom:16px;color:#c62828;font-weight:600;">{{ session('erreur') }}</p>
    @endif
    <div class="avis-grille">
      <div class="avis-score"><strong>{{ $moyenneNote }}</strong><span>NOTE</span><small>{{ $nbAvis }} avis</small></div>
      <div class="avis-liste">
        @forelse ($avis as $a)
          <article class="avis-carte">
            <span class="avatar" aria-hidden="true">{{ $a['initiales'] }}</span>
            <div class="avis-carte-corps">
              <div class="avis-carte-tete"><div><strong>{{ $a['nom'] }}</strong><small>{{ $a['dateAvi'] }}</small></div><b>{{ $a['noteAvi'] }}/5</b></div>
              <p>{{ $a['avisAvi'] }}</p>
            </div>
          </article>
        @empty
          <p class="gris">Aucun avis pour le moment. Sois le premier à donner ton avis !</p>
        @endforelse

        @if (!empty($aDejaNote))
          <div class="carte" style="margin-top:20px;padding:20px;">
            <p class="gris">Tu as déjà publié un avis sur ce film (un seul avis autorisé par client et par film).</p>
          </div>
        @else
          <form action="{{ route('film.avis', $film['idFil']) }}" method="post" class="carte" style="margin-top:20px;padding:20px;">
            @csrf
            <h3 style="margin-bottom:12px;">Laisser un avis</h3>
            <div class="champ" style="margin-bottom:12px;">
              <label for="note_spectateur">Note (1 à 5)</label>
              <select id="note_spectateur" name="note_spectateur" required>
                @for ($n = 5; $n >= 1; $n--)
                  <option value="{{ $n }}">{{ $n }} / 5</option>
                @endfor
              </select>
            </div>
            <div class="champ" style="margin-bottom:12px;">
              <label for="avis_spectateur">Votre avis</label>
              <textarea id="avis_spectateur" name="avis_spectateur" rows="3" placeholder="Partage ton ressenti sur le film…" required>{{ old('avis_spectateur') }}</textarea>
            </div>
            <button class="bouton bouton-plein" type="submit">Publier mon avis</button>
          </form>
        @endif
      </div>
    </div>
  </div>
</section>
@endsection
