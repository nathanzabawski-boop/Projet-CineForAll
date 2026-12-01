{{-- BACK : remplacer $connecte par @auth quand l'authentification sera en place --}}
@php $connecte = $connecte ?? auth()->check(); $admin = $admin ?? false; @endphp
<header class="entete">
  <div class="entete-interieur">
    {{-- Logo : un seul fichier, public/IMG/logo.jpeg (exigence du cahier des charges) --}}
    <a class="logo-lien" href="{{ route('accueil') }}" aria-label="CineForAll, retour à l'accueil">
      <img class="logo" src="{{ asset('IMG/logo.jpeg') }}" alt="CineForAll">
    </a>

    <nav class="menu" aria-label="Navigation principale">
      @if ($admin)
        <a href="{{ route('admin.films') }}" @if(request()->routeIs('admin.films*')) aria-current="page" @endif>Films</a>
        <a href="{{ route('admin.cinemas') }}" @if(request()->routeIs('admin.cinemas*')) aria-current="page" @endif>Cinémas</a>
        <a href="{{ route('accueil') }}">Retour au site</a>
      @else
        <a href="{{ route('accueil') }}" @if(request()->routeIs('accueil')) aria-current="page" @endif>Accueil</a>
        <a href="{{ route('catalogue') }}" @if(request()->routeIs('catalogue', 'film')) aria-current="page" @endif>Films</a>
        <a href="{{ route('cinemas') }}" @if(request()->routeIs('cinemas')) aria-current="page" @endif>Cinémas</a>
        <a href="{{ route('seances') }}" @if(request()->routeIs('seances', 'cinema.seances', 'reservation', 'commande')) aria-current="page" @endif>Séances</a>
        <a href="{{ route('offres') }}" @if(request()->routeIs('offres')) aria-current="page" @endif>Offres</a>
      @endif
    </nav>

    <div class="entete-actions">
      @if ($admin)
        <span class="badge-admin">ADMIN</span>
        <a class="profil-lien" href="{{ route('compte') }}"><span class="avatar" aria-hidden="true">AD</span>Admin</a>
      @elseif ($connecte)
        <a class="profil-lien" href="{{ route('compte') }}"><span class="avatar" aria-hidden="true">LD</span>Léa</a>
      @else
        <a class="bouton bouton-contour" href="{{ route('connexion') }}">Connexion</a>
        <a class="bouton bouton-plein" href="{{ route('inscription') }}">Créer un compte</a>
      @endif
    </div>
  </div>
</header>
