@extends('layouts.app')
@section('titre', $modifier ? 'Modifier un film' : 'Créer un film')
@push('styles') <link rel="stylesheet" href="{{ asset('css/admin.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><span>Administration</span> › <a href="{{ route('admin.films') }}">Films</a> › <span>{{ $modifier ? $f['titreFil'] : 'Nouveau film' }}</span></nav>
    <h1>{{ $modifier ? 'Modifier un film' : 'Créer un film' }}</h1>
    <p class="bandeau-droits">Zone réservée aux administrateurs : ces actions ne sont visibles que pour un compte avec le rôle « Admin ».</p>
  </div>
</div>
<form class="conteneur admin-contenu form-admin" action="#" method="post" enctype="multipart/form-data">
  @csrf
  <section class="carte">
    <h3>Informations du film</h3>
    <div class="champ"><label for="titre">Titre</label><input id="titre" name="titreFil" value="{{ $f['titreFil'] ?? '' }}" placeholder="Titre du film" required></div>
    <div class="ligne-champs">
      <div class="champ"><label for="date">Date de sortie</label><input id="date" name="dateSortieFil" type="date" value="{{ $f['dateSortieIso'] ?? '' }}" required></div>
      <div class="champ"><label for="duree">Durée</label><input id="duree" name="dureeFil" value="{{ $f['dureeFil'] ?? '' }}" placeholder="ex. 1h45" required></div>
    </div>
    <div class="ligne-champs">
      <div class="champ"><label for="genre">Genre</label><input id="genre" name="genreFil" value="{{ $f['genreFil'] ?? '' }}" placeholder="Science-fiction"></div>
      <div class="champ"><label for="nationalite">Nationalité</label><input id="nationalite" name="nationaliteFil" value="{{ $f['nationaliteFil'] ?? '' }}" placeholder="Américaine"></div>
    </div>
    <div class="ligne-champs">
      <div class="champ"><label for="restriction">Restriction d’âge</label>
        <select id="restriction" name="restrictionFil">@foreach (['Tout public', '-12', '-13', '-16', '-18'] as $r)<option @selected(($f['restrictionFil'] ?? '') === $r)>{{ $r }}</option>@endforeach</select></div>
      <div class="champ"><label for="langue">Langue</label><input id="langue" name="langueFil" value="{{ $f['langueFil'] ?? '' }}" placeholder="VF · VOSTFR"></div>
    </div>
    <div class="champ"><label for="realisateur">Réalisateur</label><input id="realisateur" name="realisateur" value="{{ $f['realisateur'] ?? '' }}" placeholder="Rechercher un réalisateur"></div>
    <div class="champ"><span class="etiquette-champ">Acteurs</span>
      <div class="champ-puces">
        @foreach ($f['acteurs'] ?? [] as $a)<span class="puce-acteur">{{ $a }} ×</span>@endforeach
        <span class="gris">Ajouter un acteur…</span>
      </div></div>
    <div class="champ"><label for="synopsis">Synopsis</label><textarea id="synopsis" name="synopsisFil" placeholder="Résumé du film…">{{ $f['synopsisFil'] ?? '' }}</textarea></div>
    <div class="boutons-ligne">
      <a class="bouton bouton-contour" href="{{ route('admin.films') }}">Annuler</a>
      <button class="bouton bouton-plein" type="submit">{{ $modifier ? 'Enregistrer les modifications' : 'Enregistrer le film' }}</button>
      @if ($modifier)<a class="bouton bouton-contour" href="#">Supprimer le film</a>@endif
    </div>
  </section>
  <section class="carte">
    <h3>Affiche</h3>
    <div class="zone-affiche">
      <strong>{{ $modifier ? 'Affiche actuelle' : 'Glisse l’affiche ici' }}</strong>
      <label class="bouton bouton-contour bouton-petit" for="affiche">{{ $modifier ? 'Remplacer l’image' : 'Parcourir mes fichiers' }}</label>
      <input class="sr-only" id="affiche" name="afficheFil" type="file" accept="image/jpeg,image/png">
    </div>
    <p class="note-fine">JPEG ou PNG · 2 Mo max · format portrait 2:3</p>
  </section>
</form>
@endsection
