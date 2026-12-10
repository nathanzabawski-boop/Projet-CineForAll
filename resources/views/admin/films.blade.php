@extends('layouts.app')
@section('titre', 'Gestion des films')
@push('styles') <link rel="stylesheet" href="{{ asset('css/admin.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><span>Administration</span> › <span>Films</span></nav>
    <div class="bandeau-titre"><h1>Gestion des films</h1><a class="bouton bouton-plein" href="{{ route('admin.films.creer') }}">Nouveau film</a></div>
    <p class="bandeau-droits">Zone réservée aux administrateurs : gestion dynamique du catalogue via FilmDAO.</p>
  </div>
</div>
<div class="conteneur admin-contenu">
  @if (session('succes'))
    <p style="color:#157347;margin-bottom:16px;font-weight:600;">{{ session('succes') }}</p>
  @endif
  <form class="barre-outils" action="{{ route('admin.films') }}" method="get">
    <div class="champ champ-large"><label class="sr-only" for="q">Rechercher</label><input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Rechercher un film, un réalisateur…"></div>
    <div class="champ"><label class="sr-only" for="genre">Genre</label>
      <select id="genre" name="genre" onchange="this.form.submit()">
        <option value="">Genre</option>
        @foreach ($genres as $g)
          <option value="{{ $g }}" @selected(($filters['genre'] ?? '') === $g)>{{ $g }}</option>
        @endforeach
      </select>
    </div>
    <div class="champ"><label class="sr-only" for="statut">Statut</label>
      <select id="statut" name="statut" onchange="this.form.submit()">
        <option value="">Statut</option>
        <option value="publie" @selected(($filters['statut'] ?? '') === 'publie')>Publié</option>
        <option value="brouillon" @selected(($filters['statut'] ?? '') === 'brouillon')>Brouillon</option>
      </select>
    </div>
  </form>
  <table class="tableau">
    <thead><tr><th>Titre</th><th>Genre</th><th>Durée</th><th>Sortie</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
      @forelse ($films as $f)
        <tr>
          <td>{{ $f['titreFil'] }}</td><td>{{ $f['genreFil'] }}</td><td>{{ $f['dureeFil'] }}</td><td>{{ $f['dateSortieFil'] }}</td>
          <td><span class="statut {{ $f['publie'] ? 'statut-ok' : 'statut-brouillon' }}">{{ $f['publie'] ? 'Publié' : 'Brouillon' }}</span></td>
          <td class="actions-ligne">
            <a href="{{ route('admin.films.modifier', $f['idFil']) }}">Modifier</a>
            <form action="{{ route('admin.films.delete', $f['idFil']) }}" method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce film ?')">
              @csrf
              <button type="submit" class="discret" style="background:none;border:none;cursor:pointer;padding:0;font:inherit;">Supprimer</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="gris">Aucun film trouvé.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
