{{-- Étapes de réservation : @include('partials.etapes', ['etape' => 2]) --}}
@php $labels = ['Séance', 'Places & tarifs', 'Paiement', 'Confirmation']; @endphp
<ol class="etapes" aria-label="Étapes de la réservation">
  @foreach ($labels as $i => $l)
    @php $n = $i + 1; $etat = $n < $etape ? 'fait' : ($n === $etape ? 'actif' : ''); @endphp
    <li class="etape {{ $etat }}"><span class="etape-rond">{{ $etat === 'fait' ? '✓' : $n }}</span>{{ $l }}</li>
    @if ($n < 4) <li class="etape-lien {{ $n < $etape ? 'fait' : '' }}" aria-hidden="true"></li> @endif
  @endforeach
</ol>
