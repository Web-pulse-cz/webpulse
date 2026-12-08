{{ $subject }}

@if ($type === 'cancelled')
Host {{ $reservation->guest_full_name }} právě zrušil svou rezervaci. Stůl je znovu volný.
@elseif ($reservation->status === 'confirmed')
Na webu {{ $site?->name }} přibyla nová rezervace. Byla automaticky potvrzena.
@else
Na webu {{ $site?->name }} přibyla nová rezervace. Čeká na vaše potvrzení v administraci.
@endif

Datum a čas: {{ $reservation->date->format('j. n. Y') }} v {{ substr($reservation->time_from, 0, 5) }}
Počet osob:  {{ $reservation->guests_count }}
Stůl:        {{ $tables }}
Jméno:       {{ $reservation->guest_full_name }}
Telefon:     {{ trim(($reservation->guest_phone_prefix ?? '').' '.($reservation->guest_phone ?? '')) }}
E-mail:      {{ $reservation->guest_email ?: '—' }}
Poznámka:    {{ $reservation->note ?: '—' }}
