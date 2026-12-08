{{ $subject }}

Dobrý den,

@switch($type)
@case('received')
děkujeme za rezervaci v {{ $restaurantName }}. Jakmile ji potvrdíme, pošleme vám další e-mail.
@break
@case('confirmed')
vaše rezervace v {{ $restaurantName }} je potvrzená.
@break
@case('reminder')
rádi bychom vám připomněli vaši rezervaci v {{ $restaurantName }}.
@break
@case('cancelled')
vaše rezervace v {{ $restaurantName }} byla zrušena. Pokud jde o omyl, ozvěte se nám prosím.
@break
@endswitch

Datum:      {{ $reservation->date->format('j. n. Y') }}
Čas:        {{ substr($reservation->time_from, 0, 5) }}
Počet osob: {{ $reservation->guests_count }}
@if ($restaurantPhone)

Máte dotaz? Zavolejte nám na {{ $restaurantPhone }}.
@endif
@if ($cancelUrl && $type !== 'cancelled')

Nemůžete přijít? Rezervaci zrušíte zde: {{ $cancelUrl }}
@endif
