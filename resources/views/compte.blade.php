@extends('layouts.app')
@section('titre', 'Mon compte')
@push('styles') <link rel="stylesheet" href="{{ asset('css/compte.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('accueil') }}">Accueil</a> › <span>Mon compte</span></nav>
    <div class="compte-entete"><span class="avatar" aria-hidden="true">LD</span><div><h1>Mon compte</h1><p class="gris">{{ $compte['prenom'] }} {{ $compte['nom'] }} · {{ $compte['mail'] }}</p></div></div>
  </div>
</div>
<div class="conteneur compte-grille">
  <section class="carte">
    <h3>Mes réservations</h3>
    @foreach ($reservations as $r)
      <div class="reservation-ligne">
        <div><strong>{{ $r['titreFil'] }}</strong><span>{{ $r['nomCin'] }} · {{ $r['dateSea'] }} à {{ $r['heureSea'] }} · {{ $r['places'] }} places · n° {{ $r['idRes'] }}</span></div>
        <span class="statut {{ $r['avenir'] ? 'statut-ok' : 'statut-brouillon' }}">{{ $r['avenir'] ? 'À venir' : 'Passée' }}</span>
      </div>
    @endforeach
  </section>
  <section class="carte">
    <h3>Mes informations</h3>
    <dl class="infos-liste">
      <div><dt>Nom</dt><dd>{{ $compte['prenom'] }} {{ $compte['nom'] }}</dd></div>
      <div><dt>E-mail</dt><dd>{{ $compte['mail'] }}</dd></div>
      <div><dt>Portable</dt><dd>{{ $compte['portable'] }}</dd></div>
      <div><dt>Adresse</dt><dd>{{ $compte['adresse'] }}</dd></div>
    </dl>
    <a class="bouton bouton-contour bouton-bloc" href="#">Modifier mes informations</a>
  </section>
</div>
@endsection
