<article class="carte-cinema">
  <div class="carte-cinema-photo" style="--c1:{{ $cinema['c1'] }};--c2:{{ $cinema['c2'] }}">
    <span class="etiquette">{{ $cinema['depCin'] }}</span>
  </div>
  <h3>{{ $cinema['nomCin'] }}</h3>
  <p>{{ $cinema['rueCin'] }}, {{ $cinema['codePostalCin'] }} {{ $cinema['villeCin'] }}</p>
  <p>{{ $cinema['horairesCin'] }}</p>
  <div class="etiquettes">
    <span class="etiquette">{{ $cinema['nbSallesCin'] }} salles</span>
    <span class="etiquette">{{ $cinema['accessibiliteCin'] }}</span>
  </div>
  <a class="bouton bouton-contour bouton-bloc" href="{{ route('cinema.seances', $cinema['idCin']) }}">Voir la programmation</a>
</article>
