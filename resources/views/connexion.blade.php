@extends('layouts.auth')
@section('titre', 'Connexion')
@section('contenu')
<div class="auth-boite">
  <div class="onglets"><a class="actif" href="{{ route('connexion') }}">Connexion</a><a href="{{ route('inscription') }}">Inscription</a></div>
  <h1>Content de te revoir</h1>
  <p class="gris">Connecte-toi pour retrouver tes réservations.</p>
  @if ($errors->any())
    <p style="color:#c62828;margin-bottom:12px;font-size:0.9rem;">{{ $errors->first() }}</p>
  @endif
  @if (session('erreur'))
    <p style="color:#c62828;margin-bottom:12px;font-size:0.9rem;">{{ session('erreur') }}</p>
  @endif
  <form class="auth-form" action="{{ route('connexion.submit') }}" method="post">
    @csrf
    <div class="champ"><label for="mail">Adresse e-mail</label><input id="mail" name="mailCom" type="email" autocomplete="email" placeholder="lea.dupont@email.fr" value="{{ old('mailCom') }}" required></div>
    <div class="champ"><label for="mdp">Mot de passe</label><input id="mdp" name="mdpCom" type="password" autocomplete="current-password" required></div>
    <button class="bouton bouton-plein bouton-bloc" type="submit">Se connecter</button>
  </form>
  <p class="auth-bas">Pas encore de compte ? <a href="{{ route('inscription') }}">Créer un compte</a></p>
</div>
@endsection
