<a class="carte-film" href="{{ route('film', $film['idFil']) }}">
  <div class="affiche" style="--c1:{{ $film['c1'] }};--c2:{{ $film['c2'] }}">
    @if (!empty($film['afficheUrl']))
      <img src="{{ $film['afficheUrl'] }}" alt="Affiche de {{ $film['titreFil'] }}" loading="lazy">
    @endif
  </div>
  <strong>{{ $film['titreFil'] }}</strong>
  <span>{{ $film['genreFil'] }} · {{ $film['dureeFil'] }} · {{ $film['realisateurFil'] ?? '' }} @if(!empty($film['noteFil'])) · {{ $film['noteFil'] }} / 5 @endif</span>
</a>
