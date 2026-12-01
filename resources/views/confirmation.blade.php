@extends('layouts.app')
@section('titre', 'Réservation confirmée')
@push('styles') <link rel="stylesheet" href="{{ asset('css/reservation.css') }}"> @endpush

@section('contenu')
<div class="conteneur">
  <div class="confirmation">
    @include('partials.etapes', ['etape' => 4])
    <h1>Réservation confirmée</h1>
    <p>Ta réservation n° {{ $commande['idRes'] }} est enregistrée. Un e-mail de confirmation t’a été envoyé.</p>
    <div class="ticket">
      <strong>{{ $commande['titreFil'] }}</strong>
      <p class="gris">{{ $commande['nomCin'] }} · Salle {{ $commande['numeroSal'] }}</p>
      <p class="gris">{{ $commande['dateSea'] }} · {{ $commande['heureSea'] }} · {{ $commande['langue'] }}</p>
      @foreach ($commande['lignes'] as $l)<div class="recap-ligne"><span>{{ $l['quantite'] }} × {{ $l['libelleOff'] }}</span><b>{{ $l['montant'] }} €</b></div>@endforeach
      <div class="recap-total"><span>Total</span><strong>{{ $commande['total'] }} €</strong></div>
    </div>
    <div class="confirmation-actions">
      <a class="bouton bouton-plein" href="{{ route('compte') }}">Voir mes réservations</a>
      <a class="bouton bouton-contour" href="{{ route('accueil') }}">Retour à l’accueil</a>
    </div>
  </div>
</div>
@endsection
