@extends('layouts.auth')
@section('titre', 'Inscription')
@section('contenu')
<div class="auth-boite">
  <div class="onglets"><a href="{{ route('connexion') }}">Connexion</a><a class="actif" href="{{ route('inscription') }}">Inscription</a></div>
  <h1>Créer mon compte</h1>
  <p class="gris">Renseigne les informations pour profiter de toutes les fonctionnalités.</p>
  <form class="auth-form" action="#" method="post">
    @csrf
    <div class="ligne-champs">
      <div class="champ"><label for="nom">Nom</label><input id="nom" name="nomCli" autocomplete="family-name" placeholder="Dupont" required></div>
      <div class="champ"><label for="pre">Prénom</label><input id="pre" name="preCli" autocomplete="given-name" placeholder="Léa" required></div>
    </div>
    <div class="champ"><label for="mail">Adresse e-mail</label><input id="mail" name="mailCom" type="email" autocomplete="email" placeholder="lea.dupont@email.fr" required></div>
    <div class="ligne-champs">
      <div class="champ"><label for="mdp">Mot de passe</label><input id="mdp" name="mdpCom" type="password" autocomplete="new-password" required></div>
      <div class="champ"><label for="mdp2">Confirmer le mot de passe</label><input id="mdp2" name="mdpCom_confirmation" type="password" autocomplete="new-password" required></div>
    </div>
    <div class="ligne-champs">
      <div class="champ"><label for="naissance">Date de naissance</label><input id="naissance" name="dateNaissanceCli" type="date" autocomplete="bday"></div>
      <div class="champ"><label for="portable">Portable</label><input id="portable" name="portableCli" type="tel" autocomplete="tel" placeholder="06 00 00 00 00"></div>
    </div>
    <div class="champ"><label for="adresse">Adresse</label><input id="adresse" name="adresseCli" autocomplete="street-address" placeholder="12 rue de la République"></div>
    <div class="ligne-champs">
      <div class="champ"><label for="cp">Code postal</label><input id="cp" name="cpCli" inputmode="numeric" autocomplete="postal-code" placeholder="69003"></div>
      <div class="champ"><label for="ville">Ville</label><input id="ville" name="villeCli" autocomplete="address-level2" placeholder="Lyon"></div>
    </div>
    <label class="case"><input type="checkbox" name="actualitesCom" checked> Je souhaite recevoir les actualités de CineForAll</label>
    <label class="case"><input type="checkbox" name="cgu" required> J’accepte les conditions générales d’utilisation</label>
    <button class="bouton bouton-plein bouton-bloc" type="submit">Créer mon compte</button>
  </form>
  <p class="auth-bas">Déjà un compte ? <a href="{{ route('connexion') }}">Se connecter</a></p>
</div>
@endsection
