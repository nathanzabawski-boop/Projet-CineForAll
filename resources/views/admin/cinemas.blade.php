@extends('layouts.app')
@section('titre', 'Gestion des cinémas')
@push('styles') <link rel="stylesheet" href="{{ asset('css/admin.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><span>Administration</span> › <span>Cinémas</span></nav>
    <div class="bandeau-titre"><h1>Gestion des cinémas</h1><a class="bouton bouton-plein" href="#">Nouveau cinéma</a></div>
    <p class="bandeau-droits">Zone réservée aux administrateurs : ces actions ne sont visibles que pour un compte avec le rôle « Admin ».</p>
  </div>
</div>
<div class="conteneur admin-contenu">
  <div class="barre-outils">
    <div class="champ champ-large"><label class="sr-only" for="q">Rechercher</label><input id="q" type="search" placeholder="Rechercher un cinéma, une ville…"></div>
    <div class="champ"><label class="sr-only" for="dep">Département</label><select id="dep"><option>Département</option></select></div>
    <div class="champ"><label class="sr-only" for="statut">Statut</label><select id="statut"><option>Statut</option></select></div>
  </div>
  <table class="tableau">
    <thead><tr><th>Nom</th><th>Ville</th><th>Salles</th><th>Horaires</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
      @foreach ($cinemas as $c)
        <tr>
          <td>{{ $c['nomCin'] }}</td><td>{{ $c['villeCin'] }}</td><td>{{ $c['nbSallesCin'] }}</td><td>{{ $c['ouvertureCin'] }} – {{ $c['fermetureCin'] }}</td>
          <td><span class="statut {{ $c['ouvertCin'] ? 'statut-ok' : 'statut-brouillon' }}">{{ $c['ouvertCin'] ? 'Ouvert' : 'Fermé' }}</span></td>
          <td class="actions-ligne"><a href="{{ route('admin.cinemas.modifier', $c['idCin']) }}">Modifier</a><a class="discret" href="#">Gérer les salles</a></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection
