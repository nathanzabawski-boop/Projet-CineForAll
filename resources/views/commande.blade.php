@extends('layouts.app')
@section('titre', 'Ma commande')
@push('styles') <link rel="stylesheet" href="{{ asset('css/reservation.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('accueil') }}">Accueil</a> › <a href="{{ route('catalogue') }}">Films</a> › <span>{{ $commande['titreFil'] }}</span> › <span>Ma commande</span></nav>
    <h1>Ma commande</h1>
    @include('partials.etapes', ['etape' => 3])
  </div>
</div>

<form class="conteneur mise-page" action="{{ route('confirmation') }}" method="post">
  @csrf
  <div class="colonne">
    <section class="carte">
      <h3>Récapitulatif de ma commande</h3>
      <div class="seance-resume">
        <div class="mini-affiche" style="--c1:{{ $commande['c1'] }};--c2:{{ $commande['c2'] }}">
          @if (!empty($commande['afficheUrl']))
            <img src="{{ $commande['afficheUrl'] }}" alt="Affiche de {{ $commande['titreFil'] }}">
          @endif
        </div>
        <div>
          <h4>{{ $commande['titreFil'] }}</h4>
          <p>{{ $commande['dateSea'] }} · {{ $commande['heureSea'] }} · {{ $commande['langue'] }}</p>
          <p>{{ $commande['nomCin'] }} · Salle {{ $commande['numeroSal'] }}</p>
          <a href="{{ route('reservation', $commande['idSea']) }}">Modifier ma commande</a>
        </div>
      </div>
      <div style="margin-top:20px">
        @foreach ($commande['lignes'] as $l)
          <div class="recap-ligne"><span>{{ $l['quantite'] }} × {{ $l['libelleOff'] }}</span><b>{{ $l['montant'] }} €</b></div>
        @endforeach
        <div class="recap-total"><span>Total</span><strong>{{ $commande['total'] }} €</strong></div>
      </div>
    </section>

    <section class="carte">
      <h3>Moyen de paiement</h3>
      <label class="option-paiement"><input type="radio" name="paiement" value="carte" checked><span><strong>Carte bancaire</strong><small>Visa, Mastercard, CB</small></span></label>
      <label class="option-paiement"><input type="radio" name="paiement" value="paypal"><span><strong>PayPal</strong><small>Paiement via votre compte PayPal</small></span></label>
      <label class="option-paiement"><input type="radio" name="paiement" value="applepay"><span><strong>Apple Pay</strong><small>Paiement rapide sur appareil Apple</small></span></label>
      <div class="formulaire-carte">
        <strong>Informations de la carte</strong>
        <div class="champ"><label for="numero">Numéro de carte</label><input id="numero" name="numeroCarte" inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456"></div>
        <div class="champ"><label for="titulaire">Nom du titulaire</label><input id="titulaire" name="titulaire" autocomplete="cc-name" placeholder="Léa Dupont"></div>
        <div class="ligne-champs">
          <div class="champ"><label for="expiration">Date d’expiration</label><input id="expiration" name="expiration" autocomplete="cc-exp" placeholder="MM / AA"></div>
          <div class="champ"><label for="cvv">Cryptogramme (CVV)</label><input id="cvv" name="cvv" inputmode="numeric" autocomplete="cc-csc" placeholder="123"></div>
        </div>
      </div>
    </section>
  </div>

  <aside class="recap" aria-label="Total à payer">
    <h3>Total à payer</h3>
    <div class="recap-total"><span>Total</span><strong>{{ $commande['total'] }} €</strong></div>
    <label class="case"><input type="checkbox" name="cgv" required> J’accepte les conditions générales de vente</label>
    <button class="bouton bouton-plein bouton-bloc" type="submit">Payer {{ $commande['total'] }} €</button>
    <p class="recap-note">Paiement sécurisé. Tes billets sont envoyés par e-mail et disponibles dans Mon compte.</p>
    <a class="recap-retour" href="{{ route('reservation', $commande['idSea']) }}">← Retour aux places &amp; tarifs</a>
  </aside>
</form>
@endsection
