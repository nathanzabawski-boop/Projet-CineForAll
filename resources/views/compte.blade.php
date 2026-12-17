@extends('layouts.app')
@section('titre', 'Mon compte')
@push('styles') <link rel="stylesheet" href="{{ asset('css/compte.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><a href="{{ route('accueil') }}">Accueil</a> › <span>Mon compte</span></nav>
    <div class="compte-entete"><span class="avatar" aria-hidden="true">{{ $compte['initiales'] ?? 'LD' }}</span><div><h1>Mon compte</h1><p class="gris">{{ $compte['prenom'] }} {{ $compte['nom'] }} · {{ $compte['mail'] }}</p></div></div>
  </div>
</div>
<div class="conteneur compte-grille">
  <section class="carte">
    <h3>Mes réservations</h3>
    @if (session('succes'))
      <p style="color:#157347;margin-bottom:12px;font-weight:600;">{{ session('succes') }}</p>
    @endif
    @forelse ($reservations as $r)
      <div class="reservation-ligne">
        <div><strong>{{ $r['titreFil'] }}</strong><span>{{ $r['nomCin'] }} · {{ $r['dateSea'] }} à {{ $r['heureSea'] }} · {{ $r['places'] }} place(s) · {{ $r['idRes'] }}</span></div>
        <div style="display:flex;align-items:center;gap:10px;">
          <span class="statut {{ $r['avenir'] ? 'statut-ok' : 'statut-brouillon' }}">{{ $r['statut'] ?? ($r['avenir'] ? 'À venir' : 'Passée') }}</span>
          <a class="bouton bouton-contour bouton-petit" href="{{ route('billet.show', $r['idReservation']) }}">Voir le billet</a>
        </div>
      </div>
    @empty
      <p class="gris">Aucune réservation enregistrée pour le moment.</p>
    @endforelse
  </section>
  <section class="carte">
    <h3>Mes informations</h3>
    <dl class="infos-liste">
      <div><dt>Nom</dt><dd>{{ $compte['prenom'] }} {{ $compte['nom'] }}</dd></div>
      <div><dt>E-mail</dt><dd>{{ $compte['mail'] }}</dd></div>
      <div><dt>Portable</dt><dd>{{ $compte['portable'] }}</dd></div>
      <div><dt>Adresse</dt><dd>{{ $compte['adresse'] }}</dd></div>
    </dl>
    @if (!empty($compte['isAdmin']))
      <a class="bouton bouton-plein bouton-bloc" style="margin-bottom:10px;" href="{{ route('admin.films') }}">Accéder à l’administration</a>
    @endif
    <form action="{{ route('deconnexion') }}" method="post">
      @csrf
      <button class="bouton bouton-contour bouton-bloc" type="submit">Se déconnecter</button>
    </form>
  </section>
</div>
@endsection
