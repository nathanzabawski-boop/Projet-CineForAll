@extends('layouts.app')
@section('titre', 'Réservation')
@push('styles') <link rel="stylesheet" href="{{ asset('css/reservation.css') }}"> @endpush
@push('scripts') <script src="{{ asset('js/reservation.js') }}" defer></script> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('accueil') }}">Accueil</a> › <a href="{{ route('catalogue') }}">Films</a> › <span>{{ $seance['titreFil'] }}</span> › <span>Réservation</span></nav>
    <h1>Réserver ma séance</h1>
    @include('partials.etapes', ['etape' => 2])
  </div>
</div>

{{-- data-dispo = places restantes dans la salle pour cette séance ; data-max = plafond par commande (à valider avec le client) --}}
<form class="conteneur mise-page" data-reservation data-dispo="{{ $seance['placesDisponiblesSea'] }}" data-max="10" action="{{ route('commande') }}" method="post">
  @csrf
  <input type="hidden" name="id_seance" value="{{ $seance['idSea'] }}">
  <div class="colonne">
    <section class="carte">
      <h3>Votre séance</h3>
      <div class="seance-resume">
        <div class="mini-affiche" style="--c1:{{ $seance['c1'] }};--c2:{{ $seance['c2'] }}">
          @if (!empty($seance['afficheUrl']))
            <img src="{{ $seance['afficheUrl'] }}" alt="Affiche de {{ $seance['titreFil'] }}">
          @endif
        </div>
        <div>
          <h4>{{ $seance['titreFil'] }}</h4>
          <p>{{ $seance['dateSea'] }} · {{ $seance['heureSea'] }} · {{ $seance['langue'] }} · {{ $seance['dureeFil'] }}</p>
          <p>{{ $seance['nomCin'] }} · Salle {{ $seance['numeroSal'] }} · {{ $seance['placesDisponiblesSea'] }} places disponibles</p>
          <a href="{{ route('cinema.seances', $seance['idCin']) }}">Modifier la séance</a>
        </div>
      </div>
    </section>

    <section class="carte">
      <h3>Choisissez vos places</h3>
      <p class="note-places">Places disponibles = capacité de la salle − places déjà réservées pour cette séance. Maximum 10 places par commande.</p>
      @foreach ($offres as $o)
        <div class="tarif" data-tarif data-prix="{{ $o['prix'] }}" data-nom="{{ $o['libelleOff'] }}">
          <div><strong>{{ $o['libelleOff'] }}</strong><small>{{ $o['conditionOff'] }}</small></div>
          <div class="tarif-droite">
            <span class="tarif-prix">{{ number_format($o['prix'], 2, ',', ' ') }} €</span>
            <div class="compteur">
              <button class="moins" type="button" aria-label="Retirer une place {{ $o['libelleOff'] }}">−</button>
              <output>0</output>
              <button class="plus" type="button" aria-label="Ajouter une place {{ $o['libelleOff'] }}">+</button>
              <input type="hidden" name="places[{{ $o['idOff'] }}]" value="{{ $o['defaut'] }}">
            </div>
          </div>
        </div>
      @endforeach
    </section>
  </div>

  <aside class="recap" aria-label="Récapitulatif">
    <h3>Récapitulatif</h3>
    <div data-lignes></div>
    <div class="recap-total"><span>Total</span><strong data-total>0,00 €</strong></div>
    <button class="bouton bouton-plein bouton-bloc" type="submit" data-valider>Continuer vers le paiement</button>
  </aside>
</form>
@endsection
