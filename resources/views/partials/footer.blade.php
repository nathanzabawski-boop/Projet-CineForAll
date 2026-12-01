<footer class="pied">
  <div class="pied-haut">
    <div>
      {{-- Même fichier logo.jpeg, passé en blanc par le CSS (.logo-blanc) --}}
      <img class="logo-blanc" src="{{ asset('IMG/logo.jpeg') }}" alt="CineForAll">
      <p>Consultez les films, découvrez les cinémas et réservez vos séances en quelques clics.</p>
    </div>
    <nav aria-label="Navigation">
      <h4>Navigation</h4>
      <ul>
        <li><a href="{{ route('catalogue') }}">Films</a></li>
        <li><a href="{{ route('cinemas') }}">Cinémas</a></li>
        <li><a href="{{ route('seances') }}">Séances</a></li>
        <li><a href="{{ route('offres') }}">Offres</a></li>
      </ul>
    </nav>
    <nav aria-label="Aide">
      <h4>Aide</h4>
      <ul><li><a href="#">FAQ</a></li><li><a href="#">Contact</a></li><li><a href="#">Accessibilité</a></li></ul>
    </nav>
    <nav aria-label="Légal">
      <h4>Légal</h4>
      <ul><li><a href="#">Mentions légales</a></li><li><a href="#">CGU</a></li><li><a href="#">Confidentialité</a></li></ul>
    </nav>
  </div>
  <p class="pied-bas">© 2026 CineForAll – Application web de réservation de séances de cinéma</p>
</footer>
