@extends('layouts.app')
@section('titre', 'Modifier un cinéma')
@push('styles') <link rel="stylesheet" href="{{ asset('css/admin.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><span>Administration</span> › <a href="{{ route('admin.cinemas') }}">Cinémas</a> › <span>{{ $c['nomCin'] }}</span></nav>
    <h1>Modifier un cinéma</h1>
    <p class="bandeau-droits">Zone réservée aux administrateurs : ces actions ne sont visibles que pour un compte avec le rôle « Admin ».</p>
  </div>
</div>
<form class="conteneur admin-contenu form-admin" action="#" method="post">
  @csrf
  <section class="carte">
    <h3>Informations du cinéma</h3>
    <div class="champ"><label for="nom">Nom</label><input id="nom" name="nomCin" value="{{ $c['nomCin'] }}" required></div>
    <div class="champ"><label for="rue">Rue</label><input id="rue" name="rueCin" value="{{ $c['rueCin'] }}"></div>
    <div class="ligne-champs">
      <div class="champ"><label for="cp">Code postal</label><input id="cp" name="codePostalCin" value="{{ $c['codePostalCin'] }}"></div>
      <div class="champ"><label for="ville">Ville</label><input id="ville" name="villeCin" value="{{ $c['villeCin'] }}"></div>
    </div>
    <div class="ligne-champs">
      <div class="champ"><label for="tel">Téléphone</label><input id="tel" name="telCin" value="{{ $c['telCin'] }}"></div>
      <div class="champ"><label for="acces">Accessibilité</label><input id="acces" name="accessibiliteCin" value="{{ $c['accessibiliteCin'] }}"></div>
    </div>
    <div class="ligne-champs">
      <div class="champ"><label for="ouv">Heure d’ouverture</label><input id="ouv" name="heureOuvertureCin" type="time" value="{{ $c['ouvertureCin'] }}"></div>
      <div class="champ"><label for="fer">Heure de fermeture</label><input id="fer" name="heureFermetureCin" type="time" value="{{ $c['fermetureCin'] }}"></div>
    </div>
    <label class="case"><input type="checkbox" name="ouvertFermeCin" @checked($c['ouvertCin'])> Cinéma ouvert au public</label>
    <div class="champ"><label for="pres">Présentation</label><textarea id="pres" name="presentationCin">{{ $c['presentationCin'] }}</textarea></div>
    <div class="boutons-ligne">
      <a class="bouton bouton-contour" href="{{ route('admin.cinemas') }}">Annuler</a>
      <button class="bouton bouton-plein" type="submit">Enregistrer les modifications</button>
    </div>
  </section>
  <section class="carte">
    <h3>Salles et capacité</h3>
    <p><strong class="lien-rouge">Nombre de salles : {{ count($salles) }} (calculé)</strong></p>
    @foreach ($salles as $s)
      <div class="salle-ligne"><strong>Salle {{ $s['numeroSal'] }}</strong>
        <div class="champ"><label class="sr-only" for="salle-{{ $s['numeroSal'] }}">Capacité de la salle {{ $s['numeroSal'] }}</label><input id="salle-{{ $s['numeroSal'] }}" name="capaciteSal[{{ $s['numeroSal'] }}]" type="number" min="1" value="{{ $s['capaciteSal'] }}"><span class="gris">places</span></div></div>
    @endforeach
    <a class="lien-rouge" href="#">+ Ajouter une salle</a>
    <p class="note-fine regle-carte">Places disponibles d’une séance = capacité de la salle − places déjà réservées pour la séance.</p>
  </section>
</form>
@endsection
