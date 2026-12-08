@extends('emails._layout.html')

@section('logo')
    <div style="font-size: 18px; font-weight: 800; color: #0f172a;">{{ $restaurantName }}</div>
@endsection

@section('title', $subject)

@section('subtitle')
    @switch($type)
        @case('received') Rezervaci jsme přijali a brzy ji potvrdíme @break
        @case('confirmed') Těšíme se na vás @break
        @case('reminder') Připomínka vaší rezervace @break
        @case('cancelled') Rezervace byla zrušena @break
    @endswitch
@endsection

@section('body')
    <p style="font-size: 15px; line-height: 1.7; color: #334155; margin: 0 0 16px;">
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
    </p>

    <div style="margin: 24px 0; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;">
        <table style="width: 100%; border-collapse: collapse;">
            <tbody>
            <tr>
                <td style="padding: 12px 16px; font-size: 13px; font-weight: 600; color: #64748b; background-color: #f8fafc; width: 40%; border-bottom: 1px solid #f1f5f9;">Datum</td>
                <td style="padding: 12px 16px; font-size: 14px; color: #334155; border-bottom: 1px solid #f1f5f9;">{{ $reservation->date->format('j. n. Y') }}</td>
            </tr>
            <tr>
                <td style="padding: 12px 16px; font-size: 13px; font-weight: 600; color: #64748b; background-color: #f8fafc; border-bottom: 1px solid #f1f5f9;">Čas</td>
                <td style="padding: 12px 16px; font-size: 14px; color: #334155; border-bottom: 1px solid #f1f5f9;">{{ substr($reservation->time_from, 0, 5) }}</td>
            </tr>
            <tr>
                <td style="padding: 12px 16px; font-size: 13px; font-weight: 600; color: #64748b; background-color: #f8fafc;">Počet osob</td>
                <td style="padding: 12px 16px; font-size: 14px; color: #334155;">{{ $reservation->guests_count }}</td>
            </tr>
            </tbody>
        </table>
    </div>

    @if ($restaurantPhone)
        <p style="font-size: 14px; line-height: 1.7; color: #64748b; margin: 0;">
            Máte dotaz? Zavolejte nám na <strong style="color: #0f172a;">{{ $restaurantPhone }}</strong>.
        </p>
    @endif
@endsection

@if ($cancelUrl && $type !== 'cancelled')
    @section('action')
        <a href="{{ $cancelUrl }}" style="display: inline-block; padding: 12px 22px; border-radius: 10px; border: 1px solid #cbd5e1; color: #334155; font-size: 14px; font-weight: 600; text-decoration: none;">Nemůžete přijít? Zrušit rezervaci</a>
    @endsection
@endif
