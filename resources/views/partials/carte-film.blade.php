{{-- Carte film réutilisable : @include('partials.carte-film', ['film' => $film])
     BACK : $film['titreFil'] devient $film->titreFil avec les vrais modèles --}}
<a class="carte-film" href="{{ route('film', $film['idFil']) }}">
  <div class="affiche" style="--c1:{{ $film['c1'] }};--c2:{{ $film['c2'] }}">
    {{-- Affiche réelle : <img src="{{ asset('IMG/affiches/'.$film['afficheFil']) }}" alt="Affiche de {{ $film['titreFil'] }}"> --}}
  </div>
  <strong>{{ $film['titreFil'] }}</strong>
  <span>{{ $film['genreFil'] }} · {{ $film['dureeFil'] }}</span>
</a>
