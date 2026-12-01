<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('titre') – CineForAll</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lilita+One&display=swap">
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  <link rel="stylesheet" href="{{ asset('css/connexion.css') }}">
</head>
<body>
  <div class="auth">
    <aside class="auth-gauche">
      <a class="logo-lien" href="{{ route('accueil') }}" aria-label="CineForAll, retour à l'accueil">
        <img class="logo-blanc" src="{{ asset('IMG/logo.jpeg') }}" alt="CineForAll">
      </a>
      <div>
        <h1>Rejoins la séance !</h1>
        <p>Un seul compte pour consulter les films, réserver tes places et retrouver tes billets.</p>
        <ul class="auth-avantages">
          <li>Réserve en 2 clics</li>
          <li>Retrouve tes billets</li>
          <li>Reçois les actualités ciné</li>
        </ul>
      </div>
      <small>© 2026 CineForAll</small>
    </aside>
    <div class="auth-droite">
      @yield('contenu')
    </div>
  </div>
</body>
</html>
