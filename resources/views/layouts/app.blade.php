<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('titre') – CineForAll</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lilita+One&display=swap">
  {{-- global.css = styles communs ; @push('styles') = CSS propre à la page --}}
  <link rel="stylesheet" href="{{ asset('css/global.css') }}">
  @stack('styles')
</head>
<body>
  @include('partials.header')
  <main>
    @yield('contenu')
  </main>
  @include('partials.footer')
  @stack('scripts')
</body>
</html>
