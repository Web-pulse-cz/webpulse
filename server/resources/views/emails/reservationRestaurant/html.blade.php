@extends('emails._layout.html')

@section('title', $subject)
@section('subtitle', $type === 'cancelled' ? 'Host zrušil rezervaci přes odkaz v e-mailu' : 'Nová rezervace z webu')

@section('body')
    <p style="font-size: 15px; line-height: 1.7; color: #334155; margin: 0 0 16px;">
        @if ($type === 'cancelled')
            Host <strong style="color: #0f172a;">{{ $reservation->guest_full_name }}</strong> právě zrušil svou rezervaci. Stůl je znovu volný.
        @elseif ($reservation->status === 'confirmed')
            Na webu <strong style="color: #0f172a;">{{ $site?->name }}</strong> přibyla nová rezervace. Byla automaticky potvrzena.
        @else
            Na webu <strong style="color: #0f172a;">{{ $site?->name }}</strong> přibyla nová rezervace. <strong style="color: #b45309;">Čeká na vaše potvrzení</strong> v administraci.
        @endif
    </p>

    <div style="margin: 24px 0; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;">
        <table style="width: 100%; border-collapse: collapse;">
            <tbody>
            @foreach ([
                'Datum a čas' => $reservation->date->format('j. n. Y').' v '.substr($reservation->time_from, 0, 5),
                'Počet osob' => $reservation->guests_count,
                'Stůl' => $tables,
                'Jméno' => $reservation->guest_full_name,
                'Telefon' => trim(($reservation->guest_phone_prefix ?? '').' '.($reservation->guest_phone ?? '')),
                'E-mail' => $reservation->guest_email ?: '—',
                'Poznámka' => $reservation->note ?: '—',
            ] as $label => $value)
                <tr>
                    <td style="padding: 12px 16px; font-size: 13px; font-weight: 600; color: #64748b; background-color: #f8fafc; width: 40%; border-bottom: 1px solid #f1f5f9;">{{ $label }}</td>
                    <td style="padding: 12px 16px; font-size: 14px; color: #334155; border-bottom: 1px solid #f1f5f9;">{{ $value }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
