@extends('layouts.app')
@section('titre', $modifier ? 'Modifier un film' : 'Créer un film')
@push('styles') <link rel="stylesheet" href="{{ asset('css/admin.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><span>Administration</span> › <a href="{{ route('admin.films') }}">Films</a> › <span>{{ $modifier ? $f['titreFil'] : 'Nouveau film' }}</span></nav>
    <h1>{{ $modifier ? 'Modifier un film' : 'Créer un film' }}</h1>
    <p class="bandeau-droits">Zone réservée aux administrateurs : création et modification enregistrées en base de données.</p>
  </div>
</div>
<form class="conteneur admin-contenu form-admin" action="{{ $modifier ? route('admin.films.update', $f['idFil']) : route('admin.films.store') }}" method="post" enctype="multipart/form-data">
  @csrf
  <section class="carte">
    <h3>Informations du film</h3>
    @if ($errors->any())
      <p style="color:#c62828;margin-bottom:12px;">{{ $errors->first() }}</p>
    @endif
    <div class="champ"><label for="titre">Titre</label><input id="titre" name="titreFil" value="{{ old('titreFil', $f['titreFil'] ?? '') }}" placeholder="Titre du film" required></div>
    <div class="ligne-champs">
      <div class="champ"><label for="date">Date de sortie</label><input id="date" name="dateSortieFil" type="date" value="{{ old('dateSortieFil', $f['dateSortieIso'] ?? '') }}"></div>
      <div class="champ"><label for="duree">Durée</label><input id="duree" name="dureeFil" value="{{ old('dureeFil', $f['dureeFil'] ?? '2h00') }}" placeholder="ex. 1h45" required></div>
    </div>
    <div class="ligne-champs">
      <div class="champ"><label for="genre">Genre</label><input id="genre" name="genreFil" value="{{ old('genreFil', $f['genreFil'] ?? '') }}" placeholder="Science-fiction"></div>
      <div class="champ"><label for="nationalite">Nationalité</label><input id="nationalite" name="nationaliteFil" value="{{ old('nationaliteFil', $f['nationaliteFil'] ?? '') }}" placeholder="Américaine"></div>
    </div>
    <div class="ligne-champs">
      <div class="champ"><label for="restriction">Restriction d’âge</label>
        <select id="restriction" name="restrictionFil">
          @foreach (['Tous publics', 'Interdit -12 ans', 'Interdit -16 ans', 'Interdit -18 ans'] as $r)
            <option value="{{ $r }}" @selected(old('restrictionFil', $f['restrictionFil'] ?? '') === $r)>{{ $r }}</option>
          @endforeach
        </select>
      </div>
      <div class="champ"><label for="langue">Langue</label><input id="langue" name="langueFil" value="{{ old('langueFil', $f['langueFil'] ?? 'VF / VOSTFR') }}" placeholder="VF / VOSTFR"></div>
    </div>
    <div class="champ"><label for="realisateur">Réalisateur</label><input id="realisateur" name="realisateur" value="{{ old('realisateur', $f['realisateur'] ?? '') }}" placeholder="Prénom Nom"></div>
    <div class="champ"><label for="acteurs">Acteurs (séparés par des virgules)</label>
      <input id="acteurs" name="acteurs" value="{{ old('acteurs', implode(', ', $f['acteurs'] ?? [])) }}" placeholder="Timothée Chalamet, Zendaya">
    </div>
    <div class="champ"><label for="synopsis">Synopsis</label><textarea id="synopsis" name="synopsisFil" placeholder="Résumé du film…">{{ old('synopsisFil', $f['synopsisFil'] ?? '') }}</textarea></div>
    <div class="boutons-ligne">
      <a class="bouton bouton-contour" href="{{ route('admin.films') }}">Annuler</a>
      <button class="bouton bouton-plein" type="submit">{{ $modifier ? 'Enregistrer les modifications' : 'Enregistrer le film' }}</button>
    </div>
  </section>
  <section class="carte">
    <h3>Affiche</h3>
    <div class="zone-affiche">
      @if (!empty($f['afficheUrl']))
        <img src="{{ $f['afficheUrl'] }}" alt="Affiche de {{ $f['titreFil'] ?? 'film' }}" style="max-height:260px;border-radius:10px;margin-bottom:12px;">
      @endif
      <strong>{{ $modifier ? 'Affiche actuelle' : 'Glisse l’affiche ici' }}</strong>
      <label class="bouton bouton-contour bouton-petit" for="affiche">{{ $modifier ? 'Remplacer l’image' : 'Parcourir mes fichiers' }}</label>
      <input class="sr-only" id="affiche" name="afficheFil" type="file" accept="image/jpeg,image/png">
    </div>
    <p class="note-fine">JPEG ou PNG · 2 Mo max · format portrait 2:3</p>
  </section>
</form>
@endsection
