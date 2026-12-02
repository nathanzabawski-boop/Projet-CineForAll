@extends('layouts.app')
@section('titre', 'Gestion des films')
@push('styles') <link rel="stylesheet" href="{{ asset('css/admin.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><span>Administration</span> › <span>Films</span></nav>
    <div class="bandeau-titre"><h1>Gestion des films</h1><a class="bouton bouton-plein" href="{{ route('admin.films.creer') }}">Nouveau film</a></div>
    <p class="bandeau-droits">Zone réservée aux administrateurs : ces actions ne sont visibles que pour un compte avec le rôle « Admin ».</p>
  </div>
</div>
<div class="conteneur admin-contenu">
  <div class="barre-outils">
    <div class="champ champ-large"><label class="sr-only" for="q">Rechercher</label><input id="q" type="search" placeholder="Rechercher un film, un réalisateur…"></div>
    <div class="champ"><label class="sr-only" for="genre">Genre</label><select id="genre"><option>Genre</option></select></div>
    <div class="champ"><label class="sr-only" for="statut">Statut</label><select id="statut"><option>Statut</option><option>Publié</option><option>Brouillon</option></select></div>
  </div>
  <table class="tableau">
    <thead><tr><th>Titre</th><th>Genre</th><th>Durée</th><th>Sortie</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
      @foreach ($films as $f)
        <tr>
          <td>{{ $f['titreFil'] }}</td><td>{{ $f['genreFil'] }}</td><td>{{ $f['dureeFil'] }}</td><td>{{ $f['dateSortieFil'] }}</td>
          <td><span class="statut {{ $f['publie'] ? 'statut-ok' : 'statut-brouillon' }}">{{ $f['publie'] ? 'Publié' : 'Brouillon' }}</span></td>
          <td class="actions-ligne"><a href="{{ route('admin.films.modifier', $f['idFil']) }}">Modifier</a><a class="discret" href="#">Supprimer</a></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection
