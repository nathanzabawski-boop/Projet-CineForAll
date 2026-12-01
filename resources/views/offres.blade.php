@extends('layouts.app')
@section('titre', 'Offres')
@push('styles') <link rel="stylesheet" href="{{ asset('css/offres.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('accueil') }}">Accueil</a> › <span>Offres</span></nav>
    <h1>Nos offres et tarifs</h1>
    <p class="bandeau-sous-titre">Choisis le tarif qui te correspond au moment de la réservation.</p>
  </div>
</div>
<div class="conteneur grille-offres">
  @foreach ($offres as $o)
    <article class="carte offre"><strong>{{ $o['libelleOff'] }}</strong><span class="gris">{{ $o['conditionOff'] }}</span><span class="prix">{{ number_format($o['prix'], 2, ',', ' ') }} €</span></article>
  @endforeach
</div>
@endsection
