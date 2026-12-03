@extends('layouts.app')
@section('titre', $modifier ? 'Modifier un cinéma' : 'Créer un cinéma')
@push('styles') <link rel="stylesheet" href="{{ asset('css/admin.css') }}"> @endpush

@section('contenu')
<div class="bandeau">
  <div class="conteneur">
    <nav class="ariane" aria-label="Fil d’Ariane"><span>Administration</span> › <a href="{{ route('admin.cinemas') }}">Cinémas</a> › <span>{{ $modifier ? $c['nomCin'] : 'Nouveau cinéma' }}</span></nav>
    <h1>{{ $modifier ? 'Modifier un cinéma' : 'Créer un cinéma' }}</h1>
    <p class="bandeau-droits">Zone réservée aux administrateurs : modifications enregistrées en base de données via CinemaDAO.</p>
  </div>
</div>
<form class="conteneur admin-contenu form-admin" action="{{ $modifier ? route('admin.cinemas.update', $c['idCin']) : route('admin.cinemas.store') }}" method="post">
  @csrf
  <section class="carte">
    <h3>Informations du cinéma</h3>
    @if ($errors->any())
      <p style="color:#c62828;margin-bottom:12px;">{{ $errors->first() }}</p>
    @endif
    <div class="champ"><label for="nom">Nom</label><input id="nom" name="nomCin" value="{{ old('nomCin', $c['nomCin']) }}" required></div>
    <div class="champ"><label for="rue">Rue</label><input id="rue" name="rueCin" value="{{ old('rueCin', $c['rueCin']) }}"></div>
    <div class="ligne-champs">
      <div class="champ"><label for="cp">Code postal</label><input id="cp" name="codePostalCin" value="{{ old('codePostalCin', $c['codePostalCin']) }}"></div>
      <div class="champ"><label for="ville">Ville</label><input id="ville" name="villeCin" value="{{ old('villeCin', $c['villeCin']) }}" required></div>
    </div>
    <div class="ligne-champs">
      <div class="champ"><label for="tel">Téléphone</label><input id="tel" name="telCin" value="{{ old('telCin', $c['telCin']) }}"></div>
      <div class="champ"><label for="acces">Accessibilité</label><input id="acces" name="accessibiliteCin" value="{{ old('accessibiliteCin', $c['accessibiliteCin']) }}"></div>
    </div>
    <div class="ligne-champs">
      <div class="champ"><label for="ouv">Heure d’ouverture</label><input id="ouv" name="heureOuvertureCin" type="time" value="{{ old('heureOuvertureCin', $c['ouvertureCin']) }}"></div>
      <div class="champ"><label for="fer">Heure de fermeture</label><input id="fer" name="heureFermetureCin" type="time" value="{{ old('heureFermetureCin', $c['fermetureCin']) }}"></div>
    </div>
    <label class="case"><input type="checkbox" name="ouvertFermeCin" value="1" @checked(old('ouvertFermeCin', $c['ouvertCin']))> Cinéma ouvert au public</label>
    <div class="champ"><label for="pres">Présentation</label><textarea id="pres" name="presentationCin">{{ old('presentationCin', $c['presentationCin']) }}</textarea></div>
    <div class="boutons-ligne">
      <a class="bouton bouton-contour" href="{{ route('admin.cinemas') }}">Annuler</a>
      <button class="bouton bouton-plein" type="submit">{{ $modifier ? 'Enregistrer les modifications' : 'Créer le cinéma' }}</button>
    </div>
  </section>
  <section class="carte">
    <h3>Salles et capacité</h3>
    <p><strong class="lien-rouge">Nombre de salles : {{ count($salles) }}</strong></p>
    @foreach ($salles as $s)
      <div class="salle-ligne">
        <strong>{{ $s['numeroSal'] }}</strong>
        <div class="champ">
          <label class="sr-only" for="salle-{{ $s['idSal'] }}">Capacité {{ $s['numeroSal'] }}</label>
          <input id="salle-{{ $s['idSal'] }}" name="capaciteSal[{{ $s['idSal'] }}]" type="number" min="1" value="{{ $s['capaciteSal'] }}">
          <span class="gris">places</span>
        </div>
      </div>
    @endforeach
    <p class="note-fine regle-carte">Places disponibles d’une séance = capacité de la salle − places déjà réservées pour la séance.</p>
  </section>
</form>
@endsection
